# Schema HRM chuẩn hóa — 21 bảng nghiệp vụ

Bộ migration phản ánh đầy đủ Mục 9 của tài liệu **Kiến Trúc Tổng Thể Hệ Thống Quản Lý Nhân Sự (Nhóm 10)**.

## 7 Nhóm & 21 Bảng vật lý

1. **Phân quyền & Tài khoản (2)**: `roles`, `users`
2. **Tổ chức & Hồ sơ (4)**: `departments`, `positions`, `employees`, `employee_documents`
3. **Hợp đồng lao động (1)**: `contracts`
4. **Chấm công & Giải trình (2)**: `attendances`, `attendance_explanations`
5. **Nghỉ phép, Lễ & OT (4)**: `holidays`, `leave_balances`, `leave_requests`, `overtime_requests`
6. **Đánh giá KPI đa cấp (4)**: `kpi_templates`, `kpi_template_items`, `kpi_periods`, `kpi_evaluations`
7. **Bảng lương & Truy vết (4)**: `payroll_periods`, `payroll_adjustments`, `payroll_details`, `audit_logs`

Các bảng hạ tầng Laravel (`cache`, `cache_locks`, `jobs`, `job_batches`, `failed_jobs`, `sessions`) được giữ để phục vụ phiên, hàng đợi và bộ nhớ đệm.

## Khởi tạo lại database phát triển

```powershell
php artisan migrate:fresh --seed
```
