<?php
class NewsModel
{
    private $db;

    public function __construct()
    {
        $this->db = new Database();
    }

    public function getLastInsertId(): int
    {
        return (int) $this->db->lastInsertId();
    }

    public function ensureUniqueSlug(string $baseSlug, ?int $excludeId = null): string
    {
        $slug = $baseSlug;
        $counter = 2;

        while (true) {
            if ($excludeId !== null) {
                $this->db->query("SELECT id FROM news WHERE slug = :slug AND id != :id LIMIT 1");
                $this->db->bind('id', $excludeId, Database::PARAM_INT);
            } else {
                $this->db->query("SELECT id FROM news WHERE slug = :slug LIMIT 1");
            }
            $this->db->bind('slug', $slug);
            if (!$this->db->single()) {
                return $slug;
            }
            $slug = $baseSlug . '-' . $counter;
            $counter++;
        }
    }

    public function getLatestPublishedNews($limit = 6)
    {
        $this->db->query("SELECT * FROM news WHERE status = 'Published' ORDER BY COALESCE(published_at, created_at) DESC, id DESC LIMIT :limit");
        $this->db->bind('limit', (int) $limit, Database::PARAM_INT);
        return $this->db->resultSet();
    }

    public function getAllNews()
    {
        $this->db->query("SELECT * FROM news ORDER BY created_at DESC, id DESC");
        return $this->db->resultSet();
    }

    public function getNewsById($id)
    {
        $this->db->query("SELECT * FROM news WHERE id = :id LIMIT 1");
        $this->db->bind('id', (int) $id, Database::PARAM_INT);
        return $this->db->single();
    }

    public function getNewsBySlug($slug)
    {
        $this->db->query("SELECT * FROM news WHERE slug = :slug AND status = 'Published' LIMIT 1");
        $this->db->bind('slug', $slug);
        return $this->db->single();
    }

    public function addNews($data)
    {
        $uniqueSlug = $this->ensureUniqueSlug($data['slug']);
        $query = "INSERT INTO news (title, slug, thumbnail, category, summary, content, status, published_at)
                  VALUES (:title, :slug, :thumbnail, :category, :summary, :content, :status, :published_at)";
        $this->db->query($query);
        $this->db->bind('title', $data['title']);
        $this->db->bind('slug', $uniqueSlug);
        $this->db->bind('thumbnail', $data['thumbnail']);
        $this->db->bind('category', $data['category']);
        $this->db->bind('summary', $data['summary']);
        $this->db->bind('content', $data['content']);
        $this->db->bind('status', $data['status']);
        $this->db->bind('published_at', $data['status'] === 'Published' ? date('Y-m-d H:i:s') : null);

        return $this->db->execute();
    }

    public function updateNews($id, $data)
    {
        $existing = $this->getNewsById($id);
        if (!$existing) {
            return false;
        }

        $uniqueSlug = $this->ensureUniqueSlug($data['slug'], (int) $id);
        $newThumb = $data['thumbnail'] ?? null;
        $removeThumb = ($newThumb === null) && !empty($data['remove_thumbnail']);

        $query = "UPDATE news SET
                  title = :title,
                  slug = :slug,
                  category = :category,
                  summary = :summary,
                  content = :content,
                  status = :status";

        if ($newThumb !== null) {
            $query .= ", thumbnail = :thumbnail";
        } elseif ($removeThumb) {
            $query .= ", thumbnail = NULL";
        }

        if ($data['status'] === 'Published') {
            $query .= ", published_at = COALESCE(published_at, CURRENT_TIMESTAMP)";
        }

        $query .= " WHERE id = :id";

        $this->db->query($query);
        $this->db->bind('title', $data['title']);
        $this->db->bind('slug', $uniqueSlug);
        $this->db->bind('category', $data['category']);
        $this->db->bind('summary', $data['summary']);
        $this->db->bind('content', $data['content']);
        $this->db->bind('status', $data['status']);
        if ($newThumb !== null) {
            $this->db->bind('thumbnail', $newThumb);
        }
        $this->db->bind('id', (int) $id, Database::PARAM_INT);

        $ok = $this->db->execute();
        if ($ok && ($newThumb !== null || $removeThumb) && !empty($existing['thumbnail']) && $existing['thumbnail'] !== $newThumb) {
            Security::deleteFile($existing['thumbnail']);
        }
        return $ok;
    }

    public function deleteNews($id)
    {
        $existing = $this->getNewsById($id);
        if (!$existing) {
            return false;
        }

        $this->db->query("DELETE FROM news WHERE id = :id");
        $this->db->bind('id', (int) $id, Database::PARAM_INT);
        $ok = $this->db->execute();

        if ($ok && !empty($existing['thumbnail'])) {
            Security::deleteFile($existing['thumbnail']);
        }
        return $ok;
    }
}
