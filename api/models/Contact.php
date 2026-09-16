<?php
// Kapcsolatfelvétel modell

class Contact {
    private $db;

    public function __construct($db) {
        $this->db = $db;
    }

    public function submit($data) {
        $stmt = $this->db->prepare(
            'INSERT INTO contact_submissions (name, email, subject, message) VALUES (?, ?, ?, ?)'
        );
        $stmt->execute([
            sanitize($data['name']),
            sanitize($data['email']),
            sanitize($data['subject'] ?? ''),
            sanitize($data['message']),
        ]);
        return $this->db->lastInsertId();
    }

    public function getAll($unreadOnly = false) {
        $sql = 'SELECT * FROM contact_submissions';
        if ($unreadOnly) {
            $sql .= ' WHERE is_read = 0';
        }
        $sql .= ' ORDER BY created_at DESC';
        return $this->db->query($sql)->fetchAll();
    }

    public function markRead($id) {
        return $this->db->prepare('UPDATE contact_submissions SET is_read = 1 WHERE id = ?')->execute([$id]);
    }

    public function delete($id) {
        return $this->db->prepare('DELETE FROM contact_submissions WHERE id = ?')->execute([$id]);
    }
}
