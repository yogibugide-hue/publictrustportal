<?php
class Issue {
    private $db;
    
    public function __construct($pdo) {
        $this->db = $pdo;
    }
    
    public function create($userId, $data) {
        $sql = "INSERT INTO issues (user_id, title, description, category, location, latitude, longitude, priority) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute([
            $userId,
            $data['title'],
            $data['description'],
            $data['category'],
            $data['location'],
            $data['latitude'] ?? null,
            $data['longitude'] ?? null,
            $data['priority'] ?? 'medium'
        ]);
    }
    
    public function getAll($filters = [], $limit = 20, $offset = 0) {
        $sql = "SELECT i.*, u.name as author_name, 
                (SELECT COUNT(*) FROM comments WHERE issue_id = i.id) as comment_count
                FROM issues i 
                JOIN users u ON i.user_id = u.id 
                WHERE 1=1";
        $params = [];
        
        if (isset($filters['status'])) {
            $sql .= " AND i.status = ?";
            $params[] = $filters['status'];
        }
        
        if (isset($filters['category'])) {
            $sql .= " AND i.category = ?";
            $params[] = $filters['category'];
        }
        
        $sql .= " ORDER BY i.created_at DESC LIMIT ? OFFSET ?";
        $params[] = $limit;
        $params[] = $offset;
        
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }
    
    public function getById($id) {
        $sql = "SELECT i.*, u.name as author_name, u.avatar as author_avatar 
                FROM issues i 
                JOIN users u ON i.user_id = u.id 
                WHERE i.id = ?";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([$id]);
        
        // Increment views
        $updateStmt = $this->db->prepare("UPDATE issues SET views = views + 1 WHERE id = ?");
        $updateStmt->execute([$id]);
        
        return $stmt->fetch();
    }
    
    public function vote($userId, $issueId, $voteType) {
        // Check if already voted
        $checkStmt = $this->db->prepare("SELECT * FROM votes WHERE user_id = ? AND issue_id = ?");
        $checkStmt->execute([$userId, $issueId]);
        $existing = $checkStmt->fetch();
        
        if ($existing) {
            if ($existing['vote_type'] === $voteType) {
                // Remove vote
                $deleteStmt = $this->db->prepare("DELETE FROM votes WHERE id = ?");
                $deleteStmt->execute([$existing['id']]);
                $change = ($voteType === 'upvote') ? -1 : -1;
            } else {
                // Change vote
                $updateStmt = $this->db->prepare("UPDATE votes SET vote_type = ? WHERE id = ?");
                $updateStmt->execute([$voteType, $existing['id']]);
                $change = ($voteType === 'upvote') ? 2 : -2;
            }
        } else {
            // New vote
            $insertStmt = $this->db->prepare("INSERT INTO votes (user_id, issue_id, vote_type) VALUES (?, ?, ?)");
            $insertStmt->execute([$userId, $issueId, $voteType]);
            $change = ($voteType === 'upvote') ? 1 : 1;
        }
        
        // Update issue vote counts
        $updateIssueStmt = $this->db->prepare("
            UPDATE issues 
            SET upvotes = (SELECT COUNT(*) FROM votes WHERE issue_id = ? AND vote_type = 'upvote'),
                downvotes = (SELECT COUNT(*) FROM votes WHERE issue_id = ? AND vote_type = 'downvote')
            WHERE id = ?
        ");
        $updateIssueStmt->execute([$issueId, $issueId, $issueId]);
        
        return true;
    }
    
    public function getIssuesByUser($userId, $limit = 10) {
        $sql = "SELECT * FROM issues WHERE user_id = ? ORDER BY created_at DESC LIMIT ?";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([$userId, $limit]);
        return $stmt->fetchAll();
    }
}
?>