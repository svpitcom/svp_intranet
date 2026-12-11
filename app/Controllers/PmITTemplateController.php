<?php
class PmITTemplateController extends PmITController
{
    public function index(): void
    {
        $this->listPage('templates');
    }
    public function export(): void
    {
        $this->exportList('templates');
    }
    public function create(): void
    {
        $this->form();
    }
    public function edit(int $id): void
    {
        $this->form($id);
    }
    private function form(int $id = 0): void
    {
        $this->read(function () use ($id) {
            $source = max(0, (int)$this->input('source', '0'));
            $row = $id ? $this->wf()->templates->requireRow($id) : ($source ? $this->wf()->templates->requireRow($source) : []);
            if ($source && !$id) {
                unset($row['pm_it_template_id']);
                $row['revision'] = '';
            }
            $this->page('catalog_form', ['kind' => 'template', 'row' => $row, 'source' => $source, 'groups' => $this->wf()->groups->listing()]);
        });
    }
    public function show(int $id): void
    {
        $this->read(fn() => $this->page('template', [
            'row' => $this->wf()->templates->requireRow($id),
            'items' => $this->wf()->items->forTemplate($id),
            'checks' => $this->wf()->templateErrors($id)
        ]));
    }
    public function store(): void
    {
        $this->change(fn() => $this->wf()->saveTemplate($_POST, 0, (int)$this->input('source', '0')), '/pm-it/templates/create', fn($id) => '/pm-it/templates/' . $id);
    }
    public function update(int $id): void
    {
        $this->change(fn() => $this->wf()->saveTemplate($_POST, $id), '/pm-it/templates/' . $id . '/edit', '/pm-it/templates/' . $id);
    }
    public function publish(int $id): void
    {
        $this->change(fn() => $this->wf()->publish($id), '/pm-it/templates/' . $id, '/pm-it/templates/' . $id);
    }
    public function destroy(int $id): void
    {
        $this->change(fn() => $this->wf()->retire($id), '/pm-it/templates/' . $id, '/pm-it/templates/' . $id);
    }
    public function endValidity(int $id): void
    {
        $this->change(fn() => $this->wf()->endValidity($id, $this->input('expiry_date', '')), '/pm-it/templates/' . $id, '/pm-it/templates/' . $id);
    }
}
