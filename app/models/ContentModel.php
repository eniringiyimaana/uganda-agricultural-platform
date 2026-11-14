<?php
namespace App\Models;

class ArticleModel extends BaseModel
{
    protected string $table = 'content_articles';
    protected array $fillable = [
        'author_id', 'category_id', 'title', 'slug', 'summary', 'content',
        'featured_image', 'article_type', 'status', 'is_featured', 'is_downloadable',
        'download_file', 'published_at', 'language', 'target_audience', 'reading_time'
    ];
    
    public function getArticles(int $page = 1, int $perPage = 20, array $filters = []): array
    {
        $offset = ($page - 1) * $perPage;
        $where = ['ca.status = ?'];
        $params = ['published'];
        
        if (!empty($filters['category'])) {
            $where[] = "cc.slug = ?";
            $params[] = $filters['category'];
        }
        if (!empty($filters['type'])) {
            $where[] = "ca.article_type = ?";
            $params[] = $filters['type'];
        }
        if (!empty($filters['featured'])) {
            $where[] = "ca.is_featured = TRUE";
        }
        if (!empty($filters['search'])) {
            $where[] = "(ca.title LIKE ? OR ca.summary LIKE ? OR ca.content LIKE ?)";
            $search = '%' . $filters['search'] . '%';
            $params[] = $search;
            $params[] = $search;
            $params[] = $search;
        }
        
        $whereClause = 'WHERE ' . implode(' AND ', $where);
        
        $sql = "SELECT ca.*, cc.name as category_name, cc.slug as category_slug, cc.color as category_color,
                       u.first_name, u.last_name
                FROM content_articles ca
                JOIN content_categories cc ON ca.category_id = cc.id
                JOIN users u ON ca.author_id = u.id
                {$whereClause}
                ORDER BY ca.is_featured DESC, ca.published_at DESC
                LIMIT ? OFFSET ?";
        
        $params[] = $perPage;
        $params[] = $offset;
        
        $items = $this->db->fetchAll($sql, $params);
        $total = (int) $this->db->fetchColumn(
            "SELECT COUNT(*) FROM content_articles ca JOIN content_categories cc ON ca.category_id = cc.id {$whereClause}",
            array_slice($params, 0, -2)
        );
        
        return ['items' => $items, 'page' => $page, 'per_page' => $perPage, 'total' => $total, 'total_pages' => (int) ceil($total / $perPage)];
    }
    
    public function getArticleBySlug(string $slug): ?array
    {
        $article = $this->db->fetchOne(
            "SELECT ca.*, cc.name as category_name, cc.slug as category_slug,
                    u.first_name, u.last_name, u.avatar
             FROM content_articles ca
             JOIN content_categories cc ON ca.category_id = cc.id
             JOIN users u ON ca.author_id = u.id
             WHERE ca.slug = ? AND ca.status = 'published'",
            [$slug]
        );
        
        if ($article) {
            $this->db->query("UPDATE content_articles SET view_count = view_count + 1 WHERE id = ?", [$article['id']]);
        }
        
        return $article;
    }
    
    public function getFeatured(int $limit = 5): array
    {
        return $this->db->fetchAll(
            "SELECT ca.*, cc.name as category_name, cc.slug as category_slug
             FROM content_articles ca
             JOIN content_categories cc ON ca.category_id = cc.id
             WHERE ca.status = 'published' AND ca.is_featured = TRUE
             ORDER BY ca.published_at DESC
             LIMIT ?",
            [$limit]
        );
    }
    
    public function getRelated(int $articleId, int $categoryId, int $limit = 4): array
    {
        return $this->db->fetchAll(
            "SELECT ca.id, ca.title, ca.slug, ca.summary, ca.featured_image, ca.published_at
             FROM content_articles ca
             WHERE ca.id != ? AND ca.category_id = ? AND ca.status = 'published'
             ORDER BY ca.published_at DESC
             LIMIT ?",
            [$articleId, $categoryId, $limit]
        );
    }
    
    public function generateSlug(string $title): string
    {
        $slug = strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $title), '-'));
        $original = $slug;
        $count = 1;
        
        while ($this->db->fetchOne("SELECT id FROM content_articles WHERE slug = ?", [$slug])) {
            $slug = $original . '-' . $count++;
        }
        
        return $slug;
    }
    
    public function getStatistics(): array
    {
        return [
            'total_published' => (int) $this->db->fetchColumn("SELECT COUNT(*) FROM content_articles WHERE status = 'published'"),
            'total_views' => (int) $this->db->fetchColumn("SELECT COALESCE(SUM(view_count), 0) FROM content_articles"),
            'by_type' => $this->db->fetchAll("SELECT article_type, COUNT(*) as count FROM content_articles WHERE status = 'published' GROUP BY article_type"),
            'by_category' => $this->db->fetchAll("SELECT cc.name, COUNT(*) as count FROM content_articles ca JOIN content_categories cc ON ca.category_id = cc.id WHERE ca.status = 'published' GROUP BY cc.id, cc.name"),
        ];
    }
}

class ContentCategoryModel extends BaseModel
{
    protected string $table = 'content_categories';
    protected array $fillable = ['parent_id', 'name', 'slug', 'description', 'icon', 'color', 'sort_order', 'is_active'];
    
    public function getActive(): array
    {
        return $this->db->fetchAll(
            "SELECT cc.*, (SELECT COUNT(*) FROM content_articles WHERE category_id = cc.id AND status = 'published') as article_count
             FROM content_categories cc
             WHERE cc.is_active = TRUE
             ORDER BY cc.sort_order, cc.name"
        );
    }
    
    public function getWithSubcategories(): array
    {
        $parents = $this->db->fetchAll(
            "SELECT * FROM content_categories WHERE parent_id IS NULL AND is_active = TRUE ORDER BY sort_order"
        );
        
        foreach ($parents as &$parent) {
            $parent['subcategories'] = $this->db->fetchAll(
                "SELECT * FROM content_categories WHERE parent_id = ? AND is_active = TRUE ORDER BY name",
                [$parent['id']]
            );
        }
        
        return $parents;
    }
}