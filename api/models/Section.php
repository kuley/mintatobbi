<?php
// Szekciók modell

class Section {
    private $db;

    public function __construct($db) {
        $this->db = $db;
    }

    public function create($data) {
        $stmt = $this->db->prepare(
            'INSERT INTO sections (page_id, section_type, section_variant, section_order, is_visible, css_class, settings) VALUES (?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            $data['page_id'],
            $data['section_type'],
            $data['section_variant'] ?? null,
            $data['section_order'] ?? 0,
            $data['is_visible'] ?? 1,
            $data['css_class'] ?? null,
            json_encode($data['settings'] ?? [], JSON_UNESCAPED_UNICODE),
        ]);
        return $this->db->lastInsertId();
    }

    public function update($id, $data) {
        $fields = [];
        $values = [];
        $allowed = ['section_type', 'section_variant', 'section_order', 'is_visible', 'css_class'];
        foreach ($allowed as $field) {
            if (array_key_exists($field, $data)) {
                $fields[] = "$field = ?";
                $values[] = $data[$field];
            }
        }
        if (isset($data['settings'])) {
            $fields[] = 'settings = ?';
            $values[] = json_encode($data['settings'], JSON_UNESCAPED_UNICODE);
        }
        if (empty($fields)) return false;
        $values[] = $id;
        return $this->db->prepare('UPDATE sections SET ' . implode(', ', $fields) . ' WHERE id = ?')->execute($values);
    }

    public function delete($id) {
        return $this->db->prepare('DELETE FROM sections WHERE id = ?')->execute([$id]);
    }

    public function reorder($sectionIds) {
        $stmt = $this->db->prepare('UPDATE sections SET section_order = ? WHERE id = ?');
        foreach ($sectionIds as $order => $id) {
            $stmt->execute([$order, $id]);
        }
        return true;
    }

    // Blokk műveletek
    public function createBlock($data) {
        $stmt = $this->db->prepare(
            'INSERT INTO section_blocks (section_id, block_type, block_order, content) VALUES (?, ?, ?, ?)'
        );
        $stmt->execute([
            $data['section_id'],
            $data['block_type'] ?? 'card',
            $data['block_order'] ?? 0,
            json_encode($data['content'] ?? [], JSON_UNESCAPED_UNICODE),
        ]);
        return $this->db->lastInsertId();
    }

    public function updateBlock($id, $data) {
        $fields = [];
        $values = [];
        if (isset($data['block_type'])) {
            $fields[] = 'block_type = ?';
            $values[] = $data['block_type'];
        }
        if (isset($data['block_order'])) {
            $fields[] = 'block_order = ?';
            $values[] = $data['block_order'];
        }
        if (isset($data['content'])) {
            $fields[] = 'content = ?';
            $values[] = json_encode($data['content'], JSON_UNESCAPED_UNICODE);
        }
        if (empty($fields)) return false;
        $values[] = $id;
        return $this->db->prepare('UPDATE section_blocks SET ' . implode(', ', $fields) . ' WHERE id = ?')->execute($values);
    }

    public function deleteBlock($id) {
        return $this->db->prepare('DELETE FROM section_blocks WHERE id = ?')->execute([$id]);
    }

    public function reorderBlocks($blockIds) {
        $stmt = $this->db->prepare('UPDATE section_blocks SET block_order = ? WHERE id = ?');
        foreach ($blockIds as $order => $id) {
            $stmt->execute([$order, $id]);
        }
        return true;
    }
}
