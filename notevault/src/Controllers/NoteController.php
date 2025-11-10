<?php
namespace NoteVault\Controllers;

use NoteVault\Models\Note;

class NoteController
{
    private $noteModel;

    public function __construct()
    {
        $this->noteModel = new Note();
    }

    private function json($data, $status = 200)
    {
        http_response_code($status);
        header('Content-Type: application/json');
        echo json_encode($data);
        exit;
    }

    // $auth is the decoded JWT payload
    public function index(array $auth)
    {
        $notes = $this->noteModel->findAllByUser((int)$auth['sub']);
        $this->json(['notes' => $notes]);
    }

    public function show(array $auth, $id)
    {
        $note = $this->noteModel->findById((int)$id);
        if (!$note || $note['user_id'] != $auth['sub']) {
            $this->json(['error' => 'Not found'], 404);
        }
        $this->json($note);
    }

    public function create(array $auth)
    {
        $body = json_decode(file_get_contents('php://input'), true) ?? [];
        if (empty($body['title']) || empty($body['content'])) {
            $this->json(['error' => 'title and content required'], 400);
        }
        $note = $this->noteModel->create((int)$auth['sub'], $body['title'], $body['content']);
        $this->json($note, 201);
    }

    public function update(array $auth, $id)
    {
        $note = $this->noteModel->findById((int)$id);
        if (!$note || $note['user_id'] != $auth['sub']) {
            $this->json(['error' => 'Not found'], 404);
        }
        $body = json_decode(file_get_contents('php://input'), true) ?? [];
        $this->noteModel->update((int)$id, $body);
        $this->json(['message' => 'updated']);
    }

    public function archive(array $auth, $id)
    {
        $note = $this->noteModel->findById((int)$id);
        if (!$note || $note['user_id'] != $auth['sub']) {
            $this->json(['error' => 'Not found'], 404);
        }
        $body = json_decode(file_get_contents('php://input'), true) ?? [];
        $archived = isset($body['archived']) ? (bool)$body['archived'] : true;
        $this->noteModel->setArchive((int)$id, $archived);
        $this->json(['message' => $archived ? 'archived' : 'unarchived']);
    }

    public function delete(array $auth, $id)
    {
        $note = $this->noteModel->findById((int)$id);
        if (!$note || $note['user_id'] != $auth['sub']) {
            $this->json(['error' => 'Not found'], 404);
        }
        $this->noteModel->delete((int)$id);
        $this->json(['message' => 'deleted']);
    }
}
