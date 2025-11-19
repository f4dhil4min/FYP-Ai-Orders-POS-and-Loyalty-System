<?php
// app/Controllers/Customer/FeedbackController.php
namespace App\Controllers\Customer;

use App\Controllers\BaseController;
use App\Models\FeedbackModel;
use CodeIgniter\Database\Exceptions\DatabaseException;

class FeedbackController extends BaseController
{
    protected $db;
    protected $fb;

    public function __construct()
    {
        $this->db = db_connect();
        $this->fb = new FeedbackModel();
    }

    protected function currentUserId(): ?int
    {
        $id = session('customer_id') ?? session('user_id');
        return $id ? (int)$id : null;
    }

    protected function requireAuth()
    {
        if (!$this->currentUserId()) {
            return redirect()->to(site_url('app/login'))->with('error', 'Please sign in');
        }
        return null;
    }

    /** Orders that can still receive feedback (completed/ready, paid, and not yet reviewed) */
    protected function eligibleOrders(int $uid): array
    {
        $sub = $this->db->table('feedbacks')
            ->select('order_id')
            ->where('user_id', $uid);

        return $this->db->table('orders o')
            ->select('o.id,o.order_no,o.total_rm,o.created_at,o.branch_id')
            ->where('o.user_id', $uid)
            ->whereIn('o.status', ['completed','ready'])
            ->where('o.payment_status', 'paid')
            ->whereNotIn('o.id', $sub, false)
            ->orderBy('o.created_at','DESC')
            ->limit(12)
            ->get()->getResultArray();
    }

    public function index()
    {
        if ($redir = $this->requireAuth()) return $redir;

        $uid = $this->currentUserId();

        // Eligible orders for the dropdown
        $eligible = $this->eligibleOrders($uid);

        // My feedback list (join order + branch for display)
        $my = $this->db->table('feedbacks f')
            ->select('f.*, o.order_no, o.created_at AS order_at, b.name AS branch_name')
            ->join('orders o', 'o.id=f.order_id', 'left')
            ->join('branches b', 'b.id=f.branch_id', 'left')
            ->where('f.user_id', $uid)
            ->orderBy('f.created_at','DESC')
            ->get()->getResultArray();

        return view('customer/feedback', [
            'eligible' => $eligible,
            'list'     => $my,
        ]);
    }

    public function save()
    {
        if ($redir = $this->requireAuth()) return $redir;

        $uid     = $this->currentUserId();
        $orderId = (int) $this->request->getPost('order_id');
        $rating  = (int) $this->request->getPost('rating');
        $comment = trim((string) $this->request->getPost('comment'));

        // Basic validation
        if ($orderId <= 0 || $rating < 1 || $rating > 5) {
            return redirect()->back()->with('error','Please select order and rating (1–5).')->withInput();
        }

        // Ensure order belongs to user and is eligible
        $order = $this->db->table('orders')
            ->select('id, branch_id, status, payment_status, user_id')
            ->where('id', $orderId)->get()->getRowArray();

        if (!$order || (int)$order['user_id'] !== $uid) {
            return redirect()->back()->with('error','Invalid order selected.');
        }
        if (!in_array($order['status'], ['ready','completed'], true) || $order['payment_status'] !== 'paid') {
            return redirect()->back()->with('error','This order is not eligible for feedback.');
        }

        // Prevent duplicates (unique key user_id + order_id also guards this)
        $exists = $this->db->table('feedbacks')
            ->where('user_id',$uid)->where('order_id',$orderId)->countAllResults();
        if ($exists > 0) {
            return redirect()->back()->with('error','You already submitted feedback for this order.');
        }

        // Optional image upload
        $imageRel = null;
        $file = $this->request->getFile('image');
        if ($file && $file->isValid() && !$file->hasMoved()) {
            // Validate manually (optional file)
            $extOk = in_array(strtolower($file->getExtension()), ['jpg','jpeg','png','webp'], true);
            if (!$extOk) {
                return redirect()->back()->with('error','Image must be JPG/PNG/WEBP.')->withInput();
            }
            if ($file->getSizeByUnit('mb') > 3) {
                return redirect()->back()->with('error','Image max size 3MB.')->withInput();
            }

            $destDir = rtrim(FCPATH,'/').'/storage/uploads/feedbacks';
            if (!is_dir($destDir)) @mkdir($destDir, 0775, true);
            $newName = 'fb_u'.$uid.'_'.time().'.'.$file->getExtension();
            $file->move($destDir, $newName);
            $imageRel = 'storage/uploads/feedbacks/'.$newName;
        }

        $now = date('Y-m-d H:i:s');
        $data = [
            'user_id'    => $uid,
            'order_id'   => $orderId,
            'branch_id'  => $order['branch_id'] ?: null,
            'rating'     => $rating,
            'comment'    => $comment !== '' ? $comment : null,
            'image_path' => $imageRel,
            'status'     => 'published', // or 'pending' if you want moderation
            'created_at' => $now,
            'updated_at' => $now,
        ];

        try {
            $this->fb->insert($data, false);
        } catch (DatabaseException $e) {
            // Handle unique key collision gracefully
            return redirect()->back()->with('error','You already submitted feedback for this order.')->withInput();
        }

        return redirect()->to(site_url('app/feedback'))->with('success','Thanks! Your feedback was submitted.');
    }
}
