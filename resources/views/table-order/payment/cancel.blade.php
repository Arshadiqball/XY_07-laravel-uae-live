@extends('table-order.layout.table-order')
@section('style')
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/rateYo/2.3.2/jquery.rateyo.min.css">
@endsection
@section('content')
    <div class="mt-5 card shadow border border-0 rounded-top-3 rounded-bottom-3 overflow-hidden">
        <div class="card-body">
            <div class="text-center d-flex justify-content-center align-items-center mt-4">
                <i class="bi bi-check-circle-fill me-2 fs-2 text-success"></i>
                <h3 class="mb-0">Payment was Cancel</h3>
            </div>
            <div class="text-center d-flex justify-content-center mt-4">
                <p class="mb-0">Powered by</p>
                <a href="#" class="d-inline-block ms-2"><img style="height: 24px; " src="{{ asset('table/img/tapgo.png') }}" alt=""></a>
            </div>


         



         

            
            <a href="{{ ($order->order_from==1) ? route("scan-qr.table", ["id"=>$order->restaurant_table_id]) : (($order->order_from==2) ? route('scan-qr.drive', ['id'=>$order->store_id]) : route("scan-qr.walk-in", ["id"=>$order->store_id])) }}" class="btn btn-outline-primary w-100 btn-lg rounded-1 mt-3">Back to home</a>
        </div>
    </div>
@endsection

@section('script')
    <script src="https://cdnjs.cloudflare.com/ajax/libs/rateYo/2.3.2/jquery.rateyo.min.js"></script>
    <script language="javascript">
        $(function () {
            $("#rateYo").rateYo({
                precision: 2,
                fullStar: true,
                starWidth: "45px",
                normalFill: "#e7e4e4",
                spacing: "10px",
                "starSvg": `<svg xmlns="http://www.w3.org/2000/svg" version="1.1" xmlns:xlink="http://www.w3.org/1999/xlink" width="512" height="512" x="0" y="0" viewBox="0 0 49.94 49.94" style="enable-background:new 0 0 512 512" xml:space="preserve" class=""><g><path d="M48.856 22.73a3.56 3.56 0 0 0 .906-3.671 3.56 3.56 0 0 0-2.892-2.438l-12.092-1.757a1.58 1.58 0 0 1-1.19-.865L28.182 3.043a3.56 3.56 0 0 0-3.212-1.996 3.56 3.56 0 0 0-3.211 1.996L16.352 14c-.23.467-.676.79-1.191.865L3.069 16.622A3.56 3.56 0 0 0 .177 19.06a3.56 3.56 0 0 0 .906 3.671l8.749 8.528c.373.364.544.888.456 1.4L8.224 44.701a3.506 3.506 0 0 0 .781 2.904c1.066 1.267 2.927 1.653 4.415.871l10.814-5.686a1.619 1.619 0 0 1 1.472 0l10.815 5.686a3.544 3.544 0 0 0 1.666.417c1.057 0 2.059-.47 2.748-1.288a3.505 3.505 0 0 0 .781-2.904l-2.065-12.042a1.582 1.582 0 0 1 .456-1.4l8.749-8.529z"  opacity="1"  class=""></path></g></svg>`
            });
        });

    </script>
@endsection