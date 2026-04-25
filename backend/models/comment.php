<?php
class Comment {
    private $db;
    
    public function __construct($pdo) {
        $this->db = $pdo;
    }
    
    public function create($data) {
        $sql = "INSERT INTO comments (user_id, issue_id, parent_id, content) 
                VALUES (:user_id, :issue_id, :parent_id, :content)";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute([
            ':user_id' => $data['user_id'],
            ':issue_id' => $data['issue_id'],
            ':parent_id' => $data['parent_id'] ?? null,
            ':content' => $data['content']
        ]);
    }
    
    public function getByIssueId($issueId) {
        $sql = "SELECT c.*, u.name as author_name, u.avatar 
                FROM comments c 
                JOIN users u ON c.user_id = u.id 
                WHERE c.issue_id = :issue_id AND c.is_approved = 1
                ORDER BY c.created_at ASC";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':issue_id' => $issueId]);
        return $stmt->fetchAll();
    }
    
    public function getReplies($commentId) {
        $sql = "SELECT c.*, u.name as author_name, u.avatar 
                FROM comments c 
                JOIN users u ON c.user_id = u.id 
                WHERE c.parent_id = :parent_id AND c.is_approved = 1
                ORDER BY c.created_at ASC";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':parent_id' => $commentId]);
        return $stmt->fetchAll();
    }
    
    public function delete($id) {
        $sql = "DELETE FROM comments WHERE id = :id";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute([':id' => $id]);
    }
    
    public function getUserComments($userId, $limit = 10) {
        $sql = "SELECT c.*, i.title as issue_title 
                FROM comments c 
                JOIN issues i ON c.issue_id = i.id 
                WHERE c.user_id = :user_id 
                ORDER BY c.created_at DESC 
                LIMIT :limit";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':user_id' => $userId, ':limit' => $limit]);
        return $stmt->fetchAll();
    }
}
?>