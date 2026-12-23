<?php
require_once __DIR__ . '/../helpers/html_sanitizer.php';
// Hírek modell

class News {
    private $db;

    public function __construct($db) {
        $this->db = $db;
    }

    private function normalize($row) {
        if (!$row) return null;
        $row['image_url'] = absoluteUrl($row['image_url'] ?? null);
        return $row;
    }

    public function autoPublish() {
        try {
            $this->db->exec("UPDATE news SET is_published=1, publish_at=NULL WHERE publish_at IS NOT NULL AND publish_at <= NOW() AND is_published=0");
        } catch (Exception $e) { /* publish_at oszlop még nem létezik */ }
    }

    public function getAll($publishedOnly = false, $limit = null) {
        $this->autoPublish();
        $sql = 'SELECT * FROM news';
        if ($publishedOnly) {
            $sql .= ' WHERE is_published = 1';
        }
        $sql .= ' ORDER BY date_published DESC';
        if ($limit) {
            $sql .= ' LIMIT ' . (int)$limit;
        }
        return array_map([$this, 'normalize'], $this->db->query($sql)->fetchAll());
    }

    public function getBySlug($slug) {
        $stmt = $this->db->prepare('SELECT * FROM news WHERE slug = ? AND is_published = 1 LIMIT 1');
        $stmt->execute([$slug]);
        $news = $this->normalize($stmt->fetch() ?: null);
        if ($news) $news['images'] = $this->getImages($news['id']);
        return $news;
    }

    public function getById($id) {
        $stmt = $this->db->prepare('SELECT * FROM news WHERE id = ? LIMIT 1');
        $stmt->execute([$id]);
        return $this->normalize($stmt->fetch() ?: null);
    }

    public function create($data) {
        $stmt = $this->db->prepare(
            'INSERT INTO news (title, slug, excerpt, body, date_published, category, color_variant, image_url, is_published, publish_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            $data['title'],
            $data['slug'],
            $data['excerpt'] ?? '',
            sanitizeRichHtml($data['body'] ?? ''),
            $data['date_published'] ?? date('Y-m-d'),
            $data['category'] ?? 'Alapítvány',
            $data['color_variant'] ?? 'green',
            $data['image_url'] ?? null,
            $data['is_published'] ?? 1,
            $data['publish_at'] ?? null,
        ]);
        return $this->db->lastInsertId();
    }

    public function update($id, $data) {
        $fields = [];
        $values = [];
        $allowed = ['title', 'slug', 'excerpt', 'body', 'date_published', 'category', 'color_variant', 'image_url', 'is_published', 'publish_at'];
        foreach ($allowed as $field) {
            if (array_key_exists($field, $data)) {
                $fields[] = "$field = ?";
                $values[] = ($field === 'body') ? sanitizeRichHtml($data[$field]) : $data[$field];
            }
        }
        if (empty($fields)) return false;
        $values[] = $id;
        return $this->db->prepare('UPDATE news SET ' . implode(', ', $fields) . ' WHERE id = ?')->execute($values);
    }

    public function delete($id) {
        return $this->db->prepare('DELETE FROM news WHERE id = ?')->execute([$id]);
    }

    public function getImages($newsId) {
        $stmt = $this->db->prepare('SELECT id, url, caption, image_order FROM news_images WHERE news_id = ? ORDER BY image_order ASC, id ASC');
        $stmt->execute([$newsId]);
        return array_map(function($r) {
            $r['url'] = absoluteUrl($r['url'] ?? null);
            return $r;
        }, $stmt->fetchAll());
    }

    public function addImage($newsId, $url, $caption = '') {
        $stmt = $this->db->prepare('SELECT COUNT(*) FROM news_images WHERE news_id = ?');
        $stmt->execute([$newsId]);
        $order = (int)$stmt->fetchColumn();
        $stmt = $this->db->prepare('INSERT INTO news_images (news_id, url, caption, image_order) VALUES (?, ?, ?, ?)');
        $stmt->execute([$newsId, $url, $caption, $order]);
        return $this->db->lastInsertId();
    }

    public function updateImage($id, $caption) {
        return $this->db->prepare('UPDATE news_images SET caption = ? WHERE id = ?')->execute([$caption, $id]);
    }

    public function deleteImage($id) {
        return $this->db->prepare('DELETE FROM news_images WHERE id = ?')->execute([$id]);
    }

    public function reorderImages($ids) {
        $stmt = $this->db->prepare('UPDATE news_images SET image_order = ? WHERE id = ?');
        foreach ($ids as $order => $id) {
            $stmt->execute([$order, $id]);
        }
    }
}
