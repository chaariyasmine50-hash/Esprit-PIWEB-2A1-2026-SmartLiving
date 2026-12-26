<?php

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../models/ResponseModel.php';
require_once __DIR__ . '/AuthController.php';

/**
 * ResponseController - the messages of a complaint (Complaint 1 --- 1..* Response).
 *
 * Rules:
 *  - nobody can write on a closed complaint;
 *  - the first answer of the municipality moves the complaint from "open" to "in progress";
 *  - a FINAL answer of the municipality marks the complaint as "resolved";
 *  - if the citizen replies to a resolved complaint, it goes back to "in progress";
 *  - the automatic acknowledgement and the last remaining response can never be deleted (1..*).
 */
class ResponseController
{
    private PDO $db;
    private AuthController $auth;

    private const SELECT = "SELECT r.*, u.first_name, u.last_name
        FROM response r
        LEFT JOIN users u ON u.id = r.author_id";

    public function __construct(AuthController $auth)
    {
        $this->db   = Database::getConnexion();
        $this->auth = $auth;
    }

    public function findById(int $id): ?ResponseModel
    {
        $stmt = $this->db->prepare(self::SELECT . ' WHERE r.id = :id');
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        return $row ? ResponseModel::fromArray($row) : null;
    }

    /**
     * @return ResponseModel[] oldest first (it is a conversation)
     */
    public function getByComplaint(int $complaintId): array
    {
        $stmt = $this->db->prepare(self::SELECT . ' WHERE r.complaint_id = :complaint ORDER BY r.created_at ASC, r.id ASC');
        $stmt->execute(['complaint' => $complaintId]);
        return array_map(fn(array $row) => ResponseModel::fromArray($row), $stmt->fetchAll());
    }

    private function validateContent(array $post): ?string
    {
        $content = trim((string) ($post['content'] ?? ''));
        if (mb_strlen($content) < 5 || mb_strlen($content) > 2000) {
            return "The message must contain 5 to 2000 characters.";
        }
        return null;
    }

    /**
     * Reads the complaint inside the transaction (FOR UPDATE) so two answers cannot mix up its status.
     */
    private function lockComplaint(int $complaintId): ?array
    {
        $stmt = $this->db->prepare('SELECT id, user_id, status FROM complaint WHERE id = :id FOR UPDATE');
        $stmt->execute(['id' => $complaintId]);
        return $stmt->fetch() ?: null;
    }

    private function insert(string $content, string $type, bool $final, int $complaintId, int $authorId): void
    {
        $stmt = $this->db->prepare(
            'INSERT INTO response (content, author_type, is_final, complaint_id, author_id)
             VALUES (:content, :type, :final, :complaint, :author)'
        );
        $stmt->execute([
            'content'   => $content,
            'type'      => $type,
            'final'     => $final ? 1 : 0,
            'complaint' => $complaintId,
            'author'    => $authorId,
        ]);
    }

    private function setStatus(int $complaintId, string $status): void
    {
        $stmt = $this->db->prepare('UPDATE complaint SET status = :status WHERE id = :id');
        $stmt->execute(['status' => $status, 'id' => $complaintId]);
    }

    // ==============================================================
    // ADMIN answers
    // ==============================================================

    public function adminRespond(int $complaintId, int $adminId, array $post): array
    {
        if (!$this->auth->verifyCsrfToken($post['csrf_token'] ?? null)) {
            return ["Invalid security token. Please try again."];
        }
        if ($error = $this->validateContent($post)) {
            return [$error];
        }
        $final = ($post['is_final'] ?? '') === '1';

        $this->db->beginTransaction();
        try {
            $c = $this->lockComplaint($complaintId);
            if (!$c) {
                throw new RuntimeException("Complaint not found.");
            }
            if ($c['status'] === 'closed') {
                throw new RuntimeException("This complaint is closed: no more answers can be added.");
            }
            $this->insert(trim((string) $post['content']), 'admin', $final, $complaintId, $adminId);

            if ($final) {
                $this->setStatus($complaintId, 'resolved');
            } elseif (in_array($c['status'], ['open', 'resolved'], true)) {
                $this->setStatus($complaintId, 'in_progress');
            }
            $this->db->commit();
            return [];
        } catch (RuntimeException $e) {
            $this->db->rollBack();
            return [$e->getMessage()];
        } catch (Throwable $e) {
            $this->db->rollBack();
            return ["The answer could not be saved. Please try again."];
        }
    }

    // ==============================================================
    // CITIZEN replies
    // ==============================================================

    public function citizenReply(int $complaintId, int $userId, array $post): array
    {
        if (!$this->auth->verifyCsrfToken($post['csrf_token'] ?? null)) {
            return ["Invalid security token. Please try again."];
        }
        if ($error = $this->validateContent($post)) {
            return [$error];
        }

        $this->db->beginTransaction();
        try {
            $c = $this->lockComplaint($complaintId);
            if (!$c || (int) $c['user_id'] !== $userId) {
                throw new RuntimeException("Complaint not found.");
            }
            if ($c['status'] === 'closed') {
                throw new RuntimeException("This complaint is closed: you cannot reply anymore.");
            }
            $this->insert(trim((string) $post['content']), 'citizen', false, $complaintId, $userId);

            if ($c['status'] === 'resolved') {
                $this->setStatus($complaintId, 'in_progress'); // the citizen is not satisfied yet: reopen
            }
            $this->db->commit();
            return [];
        } catch (RuntimeException $e) {
            $this->db->rollBack();
            return [$e->getMessage()];
        } catch (Throwable $e) {
            $this->db->rollBack();
            return ["Your message could not be saved. Please try again."];
        }
    }

    // ==============================================================
    // ADMIN edits one of the municipality's messages
    // ==============================================================

    public function adminUpdate(int $id, array $post): array
    {
        if (!$this->auth->verifyCsrfToken($post['csrf_token'] ?? null)) {
            return ["Invalid security token. Please try again."];
        }
        if ($error = $this->validateContent($post)) {
            return [$error];
        }
        $r = $this->findById($id);
        if (!$r) {
            return ["Response not found."];
        }
        if ($r->getAuthorType() !== 'admin') {
            return ["Only the messages of the municipality can be edited."];
        }

        $this->db->beginTransaction();
        try {
            $c = $this->lockComplaint($r->getComplaintId());
            if (!$c || $c['status'] === 'closed') {
                throw new RuntimeException("This complaint is closed: its history cannot be changed.");
            }
            $stmt = $this->db->prepare('UPDATE response SET content = :content, updated_at = NOW() WHERE id = :id');
            $stmt->execute(['content' => trim((string) $post['content']), 'id' => $id]);
            $this->db->commit();
            return [];
        } catch (RuntimeException $e) {
            $this->db->rollBack();
            return [$e->getMessage()];
        } catch (Throwable $e) {
            $this->db->rollBack();
            return ["The message could not be saved. Please try again."];
        }
    }

    // ==============================================================
    // ADMIN deletes a response
    // ==============================================================

    public function adminDelete(int $id, array $post): array
    {
        if (!$this->auth->verifyCsrfToken($post['csrf_token'] ?? null)) {
            return ["Invalid security token. Please try again."];
        }
        $r = $this->findById($id);
        if (!$r) {
            return ["Response not found."];
        }
        if ($r->getAuthorType() === 'system') {
            return ["The automatic acknowledgement cannot be deleted."];
        }

        $this->db->beginTransaction();
        try {
            $c = $this->lockComplaint($r->getComplaintId());
            if ($c['status'] === 'closed') {
                throw new RuntimeException("This complaint is closed: its history cannot be changed.");
            }
            $count = $this->db->prepare('SELECT COUNT(*) FROM response WHERE complaint_id = :id');
            $count->execute(['id' => $r->getComplaintId()]);
            if ((int) $count->fetchColumn() <= 1) {
                throw new RuntimeException("A complaint must keep at least one response.");
            }

            $del = $this->db->prepare('DELETE FROM response WHERE id = :id');
            $del->execute(['id' => $id]);

            // deleting the final answer of a resolved complaint: it is not resolved anymore
            if ($r->isFinal() && $c['status'] === 'resolved') {
                $left = $this->db->prepare("SELECT COUNT(*) FROM response WHERE complaint_id = :id AND author_type = 'admin' AND is_final = 1");
                $left->execute(['id' => $r->getComplaintId()]);
                if ((int) $left->fetchColumn() === 0) {
                    $this->setStatus($r->getComplaintId(), 'in_progress');
                }
            }
            $this->db->commit();
            return [];
        } catch (RuntimeException $e) {
            $this->db->rollBack();
            return [$e->getMessage()];
        } catch (Throwable $e) {
            $this->db->rollBack();
            return ["The response could not be deleted."];
        }
    }
}
