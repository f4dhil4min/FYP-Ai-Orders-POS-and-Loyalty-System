<?php
namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Models\PaymentModel;
use CodeIgniter\Database\Exceptions\DatabaseException;

class PaymentsController extends BaseController
{
    public function index()
    {
        $rows = model(PaymentModel::class)
            ->select('payments.*, users.name, users.email')
            ->join('users','users.id=payments.user_id','left')
            ->orderBy('payments.id','DESC')->findAll();

        return view('admin/payments/list', [
            'title' => 'Payments',
            'rows'  => $rows
        ]);
    }

    /** Create counter cash payment */
    public function createCash()
    {
        return view('admin/payments/create_cash', [
            'title' => 'Record Cash Payment'
        ]);
    }

    public function storeCash()
    {
        $rules = [
            'amount'  => 'required|decimal|greater_than[0]',
            'user_id' => 'permit_empty|integer',
            'desc'    => 'permit_empty|max_length[255]'
        ];
        if (!$this->validate($rules)) {
            return redirect()->back()->withInput()->with('error',$this->validator->listErrors());
        }

        try {
            model(PaymentModel::class)->insert([
                'user_id'     => $this->request->getPost('user_id') ?: null,
                'channel'     => 'cash',
                'amount'      => (float)$this->request->getPost('amount'),
                'status'      => 'paid',
                'description' => $this->request->getPost('desc') ?: null,
                'created_at'  => date('Y-m-d H:i:s')
            ]);
        } catch (DatabaseException $e) {
            return redirect()->back()->withInput()->with('error','Save failed: '.$e->getMessage());
        }

        return redirect()->to('admin/payments')->with('success','Cash payment recorded.');
    }
}
