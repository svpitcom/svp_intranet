<?php
class PmRecordItemController extends PmITController
{
    public function save(int $id): void
    {
        $this->change(fn() => $this->wf()->saveAnswers($id, $_POST), '/pm-it/records/' . $id, '/pm-it/records/' . $id);
    }
}
