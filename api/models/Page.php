<?php
// Oldalak modell

class Page {
    private $db;

    public function __construct($db) {
        $this->db = $db;
    }

    public function getAll($publishedOnly = false) {
        $sql = 'SELECT id, slug, title, meta_description, is_home, is_published, created_at, updated_at FROM pages';
        if ($publishedOnly) {
            $sql .= ' WHERE is_published = 1';
        }
        $sql .= ' ORDER BY id ASC';
        return $this->db->query($sql)->fetchAll();
    }

    public function getBySlug($slug) {
        $stmt = $this->db->prepare('SELECT * FROM pages WHERE slug = ? AND is_published = 1 LIMIT 1');
        $stmt->execute([$slug]);
        $page = $stmt->fetch();
        if (!$page) return null;

        $page['sections'] = $this->getSections($page['id']);
        return $page;
    }

    public function getById($id) {
        $stmt = $this->db->prepare('SELECT * FROM pages WHERE id = ? LIMIT 1');
        $stmt->execute([$id]);
        $page = $stmt->fetch();
        if (!$page) return null;

        $page['sections'] = $this->getSections($id);
        return $page;
    }

    public function getSections($pageId) {
        $stmt = $this->db->prepare(
            'SELECT * FROM sections WHERE page_id = ? ORDER BY section_order ASC'
        );
        $stmt->execute([$pageId]);
        $sections = $stmt->fetchAll();

        foreach ($sections as &$section) {
            $section['settings'] = json_decode($section['settings'], true) ?: [];
            $section['blocks'] = $this->getBlocks($section['id']);
        }
        unset($section);

        return $sections;
    }

    public function getBlocks($sectionId) {
        $stmt = $this->db->prepare(
            'SELECT * FROM section_blocks WHERE section_id = ? ORDER BY block_order ASC'
        );
        $stmt->execute([$sectionId]);
        $blocks = $stmt->fetchAll();

        foreach ($blocks as &$block) {
            $block['content'] = json_decode($block['content'], true) ?: [];
        }
        unset($block);

        return $blocks;
    }

    public function create($data) {
        $stmt = $this->db->prepare(
            'INSERT INTO pages (slug, title, meta_description, is_home, is_published) VALUES (?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            $data['slug'],
            $data['title'],
            $data['meta_description'] ?? '',
            $data['is_home'] ?? 0,
            $data['is_published'] ?? 1,
        ]);
        return $this->db->lastInsertId();
    }

    public function update($id, $data) {
        $fields = [];
        $values = [];
        $allowed = ['slug', 'title', 'meta_description', 'is_home', 'is_published'];
        foreach ($allowed as $field) {
            if (isset($data[$field])) {
                $fields[] = "$field = ?";
                $values[] = $data[$field];
            }
        }
        if (empty($fields)) return false;
        $values[] = $id;
        $sql = 'UPDATE pages SET ' . implode(', ', $fields) . ' WHERE id = ?';
        return $this->db->prepare($sql)->execute($values);
    }

    public function delete($id) {
        return $this->db->prepare('DELETE FROM pages WHERE id = ?')->execute([$id]);
    }
}
