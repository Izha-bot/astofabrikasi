<?php
class NewsController extends Controller
{
    public function read($slug = '')
    {
        $slug = trim((string) $slug);
        if ($slug === '') {
            $this->redirect('');
        }

        $news = $this->model('NewsModel')->getNewsBySlug($slug);
        if (!$news) {
            http_response_code(404);
            $this->view('home/news_detail', [
                'news' => null,
                'page_title' => 'Berita tidak ditemukan'
            ]);
            return;
        }

        $this->view('home/news_detail', [
            'news' => $news,
            'page_title' => $news['title']
        ]);
    }
}
