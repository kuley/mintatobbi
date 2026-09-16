<?php
// Navigáció modell

class NavItem {
    private $db;

    public function __construct($db) {
        $this->db = $db;
    }

    public function getAll() {
        return $this->db->query(
            'SELECT * FROM nav_items WHERE is_visible = 1 ORDER BY menu_order ASC'
        )->fetchAll();
    }

    public function getAllAdmin() {
        return $this->db->query(
            'SELECT * FROM nav_items ORDER BY menu_order ASC'
        )->fetchAll();
    }

    public function create($data) {
        $stmt = $this->db->prepare(
            'INSERT INTO nav_items (label, url, css_class, is_button, menu_order, is_visible) VALUES (?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            $data['label'],
            $data['url'],
            $data['css_class'] ?? '',
            $data['is_button'] ?? 0,
            $data['menu_order'] ?? 0,
            $data['is_visible'] ?? 1,
        ]);
        return $this->db->lastInsertId();
    }

    public function update($id, $data) {
        $fields = [];
        $values = [];
        $allowed = ['label', 'url', 'css_class', 'is_button', 'menu_order', 'is_visible'];
        foreach ($allowed as $field) {
            if (array_key_exists($field, $data)) {
                $fields[] = "$field = ?";
                $values[] = $data[$field];
            }
        }
        if (empty($fields)) return false;
        $values[] = $id;
        return $this->db->prepare('UPDATE nav_items SET ' . implode(', ', $fields) . ' WHERE id = ?')->execute($values);
    }

    public function delete($id) {
        return $this->db->prepare('DELETE FROM nav_items WHERE id = ?')->execute([$id]);
    }

    public function reorder($itemIds) {
        $stmt = $this->db->prepare('UPDATE nav_items SET menu_order = ? WHERE id = ?');
        foreach ($itemIds as $order => $id) {
            $stmt->execute([$order, $id]);
        }
        return true;
    }
}
