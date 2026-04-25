<?php
class Vote {
    private $db;
    
    public function __construct($pdo) {
        $this->db = $pdo;
    }
    
    public function getUserVote($userId, $issueId) {
        $sql = "SELECT vote_type FROM votes WHERE user_id = :user_id AND issue_id = :issue_id";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':user_id' => $userId, ':issue_id' => $issueId]);
        return $stmt->fetch();
    }
    
    public function getUserVotes($userId) {
        $sql = "SELECT issue_id, vote_type FROM votes WHERE user_id = :user_id";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':user_id' => $userId]);
        return $stmt->fetchAll();
    }
    
    public function getIssueVoteCount($issueId) {
        $sql = "SELECT 
                    SUM(CASE WHEN vote_type = 'upvote' THEN 1 ELSE 0 END) as upvotes,
                    SUM(CASE WHEN vote_type = 'downvote' THEN 1 ELSE 0 END) as downvotes
                FROM votes WHERE issue_id = :issue_id";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':issue_id' => $issueId]);
        return $stmt->fetch();
    }
}
?>