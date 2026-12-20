<?php

declare(strict_types=1);

namespace App\Controllers\Staff;

use App\Controllers\BaseController;
use App\Models\RequestTypeModel;
use App\Services\RequestFields;
use CodeIgniter\Database\Exceptions\DatabaseException;
use CodeIgniter\Exceptions\PageNotFoundException;

final class RequestTypesController extends BaseController
{
    public function index(): string
    {
        return view('staff/request_types', ['types' => (new RequestTypeModel())->orderBy('id')->findAll()]);
    }

    public function save(?int $id = null)
    {
        $types = new RequestTypeModel();
        $current = $id !== null && $id > 0 ? $types->find($id) : null;
        if ($id !== null && $current === null) {
            throw PageNotFoundException::forPageNotFound();
        }
        $input = $this->request->getPost('label');
        $label = is_string($input) ? trim($input) : '';
        $unique = $id ? "is_unique[request_types.label,id,{$id}]" : 'is_unique[request_types.label]';
        if (strcasecmp($label, 'Request tracking') === 0
            || ! $this->validateData(['label' => $label], ['label' => "required|max_length[100]|{$unique}"])) {
            return $this->invalid($id, 'Enter a unique name up to 100 characters. Names in the Recycle Bin are reserved.');
        }

        $data = ['label' => $label];
        $rows = $this->request->getPost('fields');
        if ($rows !== null || $this->request->getPost('edit_fields') === '1') {
            if (isset($current['form_key'])) {
                return $this->invalid($id, 'Built-in forms have fixed fields.');
            }
            try {
                $fields = RequestFields::definitions($rows ?? []);
                $data['form_fields'] = $fields === [] ? null : json_encode($fields, JSON_THROW_ON_ERROR);
            } catch (\DomainException $exception) {
                return $this->invalid($id, $exception->getMessage());
            }
        }

        try {
            $saved = $id !== null
                ? $types->where('deleted_at', null)->update($id, $data)
                : $types->insert($data);
        } catch (DatabaseException $exception) {
            log_message('error', 'Request type save failed with database code {code}.', ['code' => $exception->getCode()]);
            $saved = false;
        }

        return $saved
            ? redirect()->to('staff/request-types')->with('success', 'Submit Request updated.')
            : $this->invalid($id, 'Could not save this request type.');
    }

    private function invalid(?int $id, string $message)
    {
        $redirect = redirect()->to('staff/request-types')->withInput()
            ->with('catalog_editor', $id ?? 0)->with('error', $message);

        return $id === null ? $redirect->with('open_modal', 'request-type-create') : $redirect;
    }

    public function archive(int $id)
    {
        $types = new RequestTypeModel();
        if (! $types->where('form_key', null)->where('id', $id)->first()) {
            throw PageNotFoundException::forPageNotFound();
        }
        if (! $types->delete($id)) {
            return redirect()->to('staff/request-types')->with('error', 'Could not archive this request type.');
        }

        return redirect()->to('staff/request-types')->with('success', 'Request type moved to the Recycle Bin.');
    }
}
