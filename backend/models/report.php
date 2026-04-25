<?php
class Report {
    private $db;
    
    public function __construct($pdo) {
        $this->db = $pdo;
    }
    
    public function create($data) {
        $sql = "INSERT INTO reports (user_id, title, content, type, incident_date, location, anonymous) 
                VALUES (:user_id, :title, :content, :type, :incident_date, :location, :anonymous)";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute([
            ':user_id' => $data['user_id'],
            ':title' => $data['title'],
            ':content' => $data['content'],
            ':type' => $data['type'],
            ':incident_date' => $data['incident_date'] ?? null,
            ':location' => $data['location'] ?? null,
            ':anonymous' => $data['anonymous'] ?? 0
        ]);
    }
    
    public function getById($id) {
        $sql = "SELECT r.*, u.name as reporter_name 
                FROM reports r 
                LEFT JOIN users u ON r.user_id = u.id 
                WHERE r.id = :id";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':id' => $id]);
        return $stmt->fetch();
    }
    
    public function getByUser($userId, $limit = 20, $offset = 0) {
        $sql = "SELECT * FROM reports 
                WHERE user_id = :user_id 
                ORDER BY created_at DESC 
                LIMIT :limit OFFSET :offset";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            ':user_id' => $userId,
            ':limit' => $limit,
            ':offset' => $offset
        ]);
        return $stmt->fetchAll();
    }
    
    public function getAll($status = null, $limit = 50, $offset = 0) {
        $sql = "SELECT r.*, u.name as reporter_name 
                FROM reports r 
                LEFT JOIN users u ON r.user_id = u.id";
        
        $params = [];
        if ($status) {
            $sql .= " WHERE r.status = :status";
            $params[':status'] = $status;
        }
        
        $sql .= " ORDER BY r.created_at DESC LIMIT :limit OFFSET :offset";
        $params[':limit'] = $limit;
        $params[':offset'] = $offset;
        
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }
    
    public function update($id, $data) {
        $fields = [];
        $params = [':id' => $id];
        
        $allowedFields = ['title', 'content', 'type', 'incident_date', 'location', 'status', 'admin_notes'];
        foreach ($allowedFields as $field) {
            if (isset($data[$field])) {
                $fields[] = "$field = :$field";
                $params[":$field"] = $data[$field];
            }
        }
        
        if (empty($fields)) return false;
        
        $sql = "UPDATE reports SET " . implode(", ", $fields) . " WHERE id = :id";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute($params);
    }
    
    public function delete($id) {
        $sql = "DELETE FROM reports WHERE id = :id";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute([':id' => $id]);
    }
    
    public function getUserReportCount($userId) {
        $sql = "SELECT COUNT(*) as count FROM reports WHERE user_id = :user_id";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':user_id' => $userId]);
        return $stmt->fetch()['count'];
    }
}
?>