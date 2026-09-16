<?php
class Program {
    private $db;

    public function __construct($db) { $this->db = $db; }

    private function normalize($row) {
        if (!$row) return null;
        $row['image_url'] = absoluteUrl($row['image_url'] ?? null);
        return $row;
    }

    public function autoPublish() {
        try {
            $this->db->exec("UPDATE programs SET is_published=1, publish_at=NULL WHERE publish_at IS NOT NULL AND publish_at <= NOW() AND is_published=0");
        } catch (Exception $e) { /* publish_at oszlop még nem létezik */ }
    }

    public function getAll($publishedOnly = false) {
        $this->autoPublish();
        $sql = 'SELECT p.*, (SELECT COUNT(*) FROM program_registrations r WHERE r.program_id = p.id) AS registration_count FROM programs p';
        if ($publishedOnly) $sql .= ' WHERE p.is_published = 1';
        $sql .= ' ORDER BY p.date_start ASC, p.id DESC';
        return array_map([$this, 'normalize'], $this->db->query($sql)->fetchAll());
    }

    public function getBySlug($slug) {
        $stmt = $this->db->prepare('SELECT * FROM programs WHERE slug = ? AND is_published = 1 LIMIT 1');
        $stmt->execute([$slug]);
        return $this->normalize($stmt->fetch() ?: null);
    }

    public function getById($id) {
        $stmt = $this->db->prepare('SELECT p.*, (SELECT COUNT(*) FROM program_registrations r WHERE r.program_id = p.id) AS registration_count FROM programs p WHERE p.id = ? LIMIT 1');
        $stmt->execute([$id]);
        return $this->normalize($stmt->fetch() ?: null);
    }

    public function create($data) {
        $stmt = $this->db->prepare(
            'INSERT INTO programs (title, slug, description, details, date_start, time_start, date_end, time_end, location, price, max_participants, color, image_url, is_published, registration_open, publish_at) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)'
        );
        $stmt->execute([
            $data['title'],
            $data['slug'] ?? slugify($data['title']),
            $data['description'] ?? '',
            $data['details'] ?? '',
            $data['date_start'] ?? null,
            $data['time_start'] ?? null,
            $data['date_end'] ?? null,
            $data['time_end'] ?? null,
            $data['location'] ?? '',
            $data['price'] ?? 'Ingyenes',
            $data['max_participants'] ?? null,
            $data['color'] ?? 'green',
            $data['image_url'] ?? null,
            $data['is_published'] ?? 1,
            $data['registration_open'] ?? 1,
            $data['publish_at'] ?? null,
        ]);
        return $this->db->lastInsertId();
    }

    public function update($id, $data) {
        $fields = []; $values = [];
        $allowed = ['title','slug','description','details','date_start','time_start','date_end','time_end','location','price','max_participants','color','image_url','is_published','registration_open','publish_at'];
        foreach ($allowed as $f) {
            if (array_key_exists($f, $data)) { $fields[] = "$f = ?"; $values[] = $data[$f]; }
        }
        if (empty($fields)) return false;
        $values[] = $id;
        return $this->db->prepare('UPDATE programs SET ' . implode(', ', $fields) . ' WHERE id = ?')->execute($values);
    }

    public function delete($id) {
        return $this->db->prepare('DELETE FROM programs WHERE id = ?')->execute([$id]);
    }

    public function getRegistrations($programId = null) {
        if ($programId) {
            $stmt = $this->db->prepare('SELECT r.*, p.title AS program_title FROM program_registrations r JOIN programs p ON r.program_id = p.id WHERE r.program_id = ? ORDER BY r.created_at DESC');
            $stmt->execute([$programId]);
        } else {
            $stmt = $this->db->query('SELECT r.*, p.title AS program_title FROM program_registrations r JOIN programs p ON r.program_id = p.id ORDER BY r.created_at DESC');
        }
        return $stmt->fetchAll();
    }

    public function register($programId, $data) {
        $prog = $this->getById($programId);
        if (!$prog || !$prog['registration_open']) return false;
        if ($prog['max_participants']) {
            $count = (int)$prog['registration_count'];
            if ($count >= $prog['max_participants']) return 'full';
        }
        $stmt = $this->db->prepare('INSERT INTO program_registrations (program_id, name, email, phone, message) VALUES (?,?,?,?,?)');
        $stmt->execute([$programId, $data['name'], $data['email'], $data['phone'] ?? '', $data['message'] ?? '']);
        return $this->db->lastInsertId();
    }

    public function markRead($id) {
        return $this->db->prepare('UPDATE program_registrations SET is_read = 1 WHERE id = ?')->execute([$id]);
    }

    public function deleteRegistration($id) {
        return $this->db->prepare('DELETE FROM program_registrations WHERE id = ?')->execute([$id]);
    }
}
