  <?php
class HomeController extends Controller
{
    public function index()
    {
        $requestModel = $this->model('RequestModel');
        $welderModel = $this->model('WelderModel');
        $newsModel = $this->model('NewsModel');

        $data = [
            'recent_requests' => $requestModel->getLatestRequests(6),
            'active_welders' => $welderModel->getActiveWelders(8),
            'latest_news' => $newsModel->getLatestPublishedNews(6)
        ];

        // Tampilkan view
        $this->view('home/index', $data);
    }
}
