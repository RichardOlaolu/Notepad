<?php
namespace NoteVault\Core;

use NoteVault\Core\Database;

abstract class BaseModel
{
    protected $db;

    public function __construct()
    {
        $this->db = Database::getInstance()->getConnection();
    }
}
