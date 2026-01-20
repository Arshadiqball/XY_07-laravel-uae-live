<form action="{{ reservation_products_update_slots_route() }}" method="POST" id="slotsForm">
    @csrf
    <input required type="hidden" name="product_id" id="product_id" value="">
    <div class="modal fade" id="slotsModal" tabindex="-1" role="dialog" aria-labelledby="slotsModalLabel"
        aria-hidden="true">
        <div class="modal-dialog modal-lg" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="slotsModalLabel">Update Time Slots</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="">Date</label>
                                <input required type="date" name="date" class="form-control"
                                    value="{{ now()->toDateString() }}">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group mt-4">
                                <button id="fetchSlots" type="button" class="btn btn-primary">Fetch Slots</button>
                            </div>
                        </div>
                        <div id="slotsTable" class="col-12">

                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
                    <button type="submit" id="updateSlotsBtn" class="btn btn-primary">Save changes</button>
                </div>
            </div>
        </div>
    </div>
</form>