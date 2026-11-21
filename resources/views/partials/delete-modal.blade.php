{{-- Modal xác nhận xóa dùng chung cho toàn bộ các bảng dữ liệu --}}
<div class="modal fade" id="confirmDeleteModal" tabindex="-1" aria-labelledby="confirmDeleteModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header border-bottom-0 pb-0">
                <div class="d-flex align-items-center gap-2 text-danger">
                    <i class="bi bi-exclamation-octagon-fill fs-4"></i>
                    <h5 class="modal-title fw-bold" id="confirmDeleteModalLabel">Xác nhận xóa dữ liệu</h5>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body py-3">
                <p class="mb-1 text-secondary" id="confirmDeleteMessage">
                    Bạn có chắc chắn muốn xóa bản ghi này không?
                </p>
                <p class="small text-muted mb-0">
                    Thao tác này không thể hoàn tác sau khi thực hiện.
                </p>
            </div>
            <div class="modal-footer border-top-0 pt-0">
                <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Hủy bỏ</button>
                <form id="confirmDeleteForm" method="POST" action="">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn btn-danger">
                        <i class="bi bi-trash3 me-1"></i> Xác nhận xóa
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>
