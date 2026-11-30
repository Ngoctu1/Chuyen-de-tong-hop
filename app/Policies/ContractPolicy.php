<?php

namespace App\Policies;

use App\Models\{Contract, User};

class ContractPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasManagementAccess();
    }

    public function view(User $user, Contract $contract): bool
    {
        if ($user->isDirector() || $user->isHrManager() || $user->isHR()) {
            return true;
        }

        if ($user->isAdmin()) {
            return true;
        }

        return $user->employee_id !== null && (int) $user->employee_id === (int) $contract->employee_id;
    }

    public function download(User $user, Contract $contract): bool
    {
        if ($user->isDirector() || $user->isHrManager() || $user->isHR()) {
            return true;
        }

        return $user->employee_id !== null
            && (int) $user->employee_id === (int) $contract->employee_id
            && in_array($contract->status, [Contract::STATUS_APPROVED, Contract::STATUS_TERMINATED], true);
    }

    public function create(User $user): bool
    {
        return $user->isHR() || $user->isHrManager();
    }

    /**
     * Chỉ được chỉnh sửa khi hợp đồng còn ở trạng thái nháp hoặc bị trả lại/từ chối,
     * và người sửa không phải là chính nhân sự sở hữu hợp đồng.
     */
    public function update(User $user, Contract $contract): bool
    {
        if (!($user->isHR() || $user->isHrManager())) {
            return false;
        }

        if ($user->employee_id !== null && (int) $user->employee_id === (int) $contract->employee_id) {
            return false;
        }

        return in_array($contract->status, [
            Contract::STATUS_DRAFT,
            Contract::STATUS_HR_RETURNED,
            Contract::STATUS_REJECTED,
        ], true);
    }

    /**
     * Tải bổ sung bản scan PDF hợp đồng giấy đã ký (minh chứng lưu trữ hồ sơ).
     */
    public function uploadSignedPdf(User $user, Contract $contract): bool
    {
        if (!($user->isHR() || $user->isHrManager())) {
            return false;
        }

        if ($user->employee_id !== null && (int) $user->employee_id === (int) $contract->employee_id) {
            return false;
        }

        return $contract->status !== Contract::STATUS_TERMINATED;
    }

    public function submit(User $user, Contract $contract): bool
    {
        return $this->update($user, $contract);
    }

    /**
     * Kiểm soát cấp 1: Trưởng phòng Nhân sự (HR Manager) kiểm tra hợp đồng ở trạng thái pending_hr_review.
     * Không tự kiểm tra hợp đồng của chính mình, không tự sửa số liệu.
     */
    public function hrReview(User $user, Contract $contract): bool
    {
        if (!$user->isHrManager()) {
            return false;
        }

        if ($user->employee_id !== null && (int) $user->employee_id === (int) $contract->employee_id) {
            return false;
        }

        return $contract->status === Contract::STATUS_PENDING_HR_REVIEW;
    }

    /**
     * Phê duyệt cấp 2 (cuối cùng): Ban Giám đốc (Director) duyệt hợp đồng ở trạng thái pending_approval.
     */
    public function approve(User $user, Contract $contract): bool
    {
        if (!$user->isDirector()) {
            return false;
        }

        if ($user->employee_id !== null && (int) $user->employee_id === (int) $contract->employee_id) {
            return false;
        }

        return $contract->status === Contract::STATUS_PENDING_APPROVAL;
    }

    public function terminate(User $user, Contract $contract): bool
    {
        if (!($user->isHrManager() || $user->isDirector())) {
            return false;
        }

        if ($user->employee_id !== null && (int) $user->employee_id === (int) $contract->employee_id) {
            return false;
        }

        return $contract->status === Contract::STATUS_APPROVED;
    }
}
