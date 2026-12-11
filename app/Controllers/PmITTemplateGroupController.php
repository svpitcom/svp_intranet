<?php
class PmITTemplateGroupController extends PmITController
{
    public function index(): void
    {
        $this->listPage('groups');
    }
    public function export(): void
    {
        $this->exportList('groups');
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
        $this->read(fn() => $this->page('catalog_form', ['kind' => 'group', 'row' => $id ? $this->wf()->groups->requireRow($id) : []]));
    }
    public function store(): void
    {
        $this->change(fn() => $this->wf()->saveGroup($_POST), '/pm-it/groups/create', '/pm-it/groups');
    }
    public function update(int $id): void
    {
        $this->change(fn() => $this->wf()->saveGroup($_POST, $id), '/pm-it/groups/' . $id . '/edit', '/pm-it/groups');
    }
    public function destroy(int $id): void
    {
        $this->change(fn() => $this->wf()->saveGroup(array_replace($this->wf()->groups->requireRow($id), ['status' => 'inactive']), $id), '/pm-it/groups', '/pm-it/groups');
    }
    public function delete(int $id): void
    {
        $this->change(fn() => $this->wf()->deleteGroup($id), '/pm-it/groups', '/pm-it/groups');
    }
}
