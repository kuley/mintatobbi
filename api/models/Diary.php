<?php
class Diary {
    private $db;

    public function __construct($db) {
        $this->db = $db;
    }

    private function normalize($row) {
        if (!$row) return null;
        $row['file_url'] = absoluteUrl($row['file_url'] ?? null);
        return $row;
    }

    public function getAll($publishedOnly = false) {
        $sql = 'SELECT * FROM diary_entries';
        if ($publishedOnly) $sql .= ' WHERE is_published = 1';
        $sql .= ' ORDER BY year DESC, id DESC';
        return array_map([$this, 'normalize'], $this->db->query($sql)->fetchAll());
    }

    public function getById($id) {
        $stmt = $this->db->prepare('SELECT * FROM diary_entries WHERE id = ? LIMIT 1');
        $stmt->execute([$id]);
        return $this->normalize($stmt->fetch() ?: null);
    }

    public function create($data) {
        $stmt = $this->db->prepare(
            'INSERT INTO diary_entries (title, year, description, file_url, file_size, is_published) VALUES (?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            $data['title'],
            (int)$data['year'],
            $data['description'] ?? '',
            $data['file_url'],
            (int)($data['file_size'] ?? 0),
            isset($data['is_published']) ? (int)$data['is_published'] : 1,
        ]);
        return $this->db->lastInsertId();
    }

    public function update($id, $data) {
        $fields = []; $values = [];
        $allowed = ['title', 'year', 'description', 'file_url', 'file_size', 'is_published'];
        foreach ($allowed as $f) {
            if (array_key_exists($f, $data)) {
                $fields[] = "$f = ?";
                $values[] = $data[$f];
            }
        }
        if (empty($fields)) return false;
        $values[] = $id;
        return $this->db->prepare('UPDATE diary_entries SET ' . implode(', ', $fields) . ' WHERE id = ?')->execute($values);
    }

    public function delete($id) {
        return $this->db->prepare('DELETE FROM diary_entries WHERE id = ?')->execute([$id]);
    }
}
