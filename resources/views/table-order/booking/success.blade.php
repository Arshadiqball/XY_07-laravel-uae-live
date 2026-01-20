@extends('table-order.layout.table-order')
@section('style')
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/rateYo/2.3.2/jquery.rateyo.min.css">
    <style>
        .no-link-styles {
        text-decoration: none; 
        color: inherit; 
    }

    .no-link-styles:hover {
        text-decoration: none; 
        color: inherit; 
    }

    </style>
@endsection
    @section('content')
    <div class="mt-5 card shadow border border-0 rounded-top-3 rounded-bottom-3 overflow-hidden">
        <div class="card-body">
            <div class="text-center d-flex justify-content-center align-items-center mt-4">
                <i class="bi bi-check-circle-fill me-2 fs-2 text-success"></i>
                <h3 class="mb-0">Booking successful</h3>
            </div>
            <div class="text-center d-flex justify-content-center mt-4">
                <p class="mb-0">Powered by</p>
                <a href="#" class="d-inline-block ms-2"><img style="height: 24px; " src="{{ asset('table/img/tapgo.png') }}" alt=""></a>
            </div>


            <div class="card text-bg-light mb-3 mt-4">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center border-bottom py-2">
                        <p class="mb-2 fst-normal">Booking Id</p>
                        <h4 class="mb-2 fst-normal">#{{ $booking->invoice_id }}</h4>
                    </div>
                    <div class="d-flex justify-content-between align-items-center border-bottom py-2">
                        <h6 class="mb-0 fst-normal ">Status</h6>
                        <span class="badge rounded-pill text-bg-success fs-6">{{ get_table_booking_status_text($booking->booking_status) }}</span>
                    </div>
                    <div class="d-flex justify-content-between align-items-center border-bottom py-2">
                        <p class="mb-0">Scheduled:</p>
                        <h6 class="mb-0">{{web_date_in_timezone($booking->booking_date,'d M Y')}}, <b>{{$booking->booking_from}} - {{$booking->booking_to  }}</b> </h6>
                    </div>
                    <div class="d-flex justify-content-between align-items-center border-bottom py-2">
                        <p class="mb-0">Persons</p>
                        <h6 class="mb-0">{{ $booking->no_of_persons }}</h6>
                    </div>
                    <div class="d-flex justify-content-between align-items-center py-2">
                        <p class="mb-0">Prefer</p>
                        <h6 class="mb-0">{{$booking->table_possition->position_name??''}}</h6>
                    </div>
                    <div class="d-flex justify-content-center border-top">
                        <span class="badge rounded-pill text-bg-secondary fs-6 mt-3 py-2 px-4">{{web_date_in_timezone($booking->booking_date,'d M Y')}}, <b>{{date('h:i a',strtotime($booking->booking_from))}} - {{ date('h:i a',strtotime($booking->booking_to))  }}</b> </span>
                    </div>
                </div>
            </div>


            <!-- <div class="experience mt-3">
                <form>
                    <p class="h6 mb-4">How's your overall experience?</p>
                    <div class="d-flex justify-content-center">
                        <div id="rateYo"></div>
                    </div>
               
                    <div class="mt-3">
                        <label for="exampleFormControlTextarea1" class="form-label">Your reviews</label>
                        <textarea class="form-control" id="exampleFormControlTextarea1" rows="3"></textarea>
                    </div>
                    <button type="submit" id="submit-review" class="btn btn-primary w-100 btn-lg rounded-1 mt-4">Submit Review and Rating</button>
                </form>
            </div> -->

            <div class="social-media mt-5 border-top pt-4">
               <a href="{{ $store->instagram_link }}" target="_blank" class="no-link-styles">
                <div class="d-flex justify-content-between align-items-center">
                    
                    <div class="d-flex justify-content-between align-items-center">
                        <i class="bi bi-instagram me-3 fs-5"></i>
                        <div>
                            <h6 class="mb-0">Instagram</h6>
                            <p class="mb-0">Follow us on social media</p>
                        </div>
                    </div>
                    <i class="bi bi-chevron-right"></i>
                </div></a>
            </div>

            <!-- <div class="payment-methods mt-3 border-top pt-4">
              <h4 class="mb-4">Get receipt via email</h4>

              <div class="mb-3">
                <label for="exampleFormControlTextarea1" class="form-label">Email</label>
                <input class="form-control form-control-lg" type="text" placeholder="Your email address" aria-label="default input example">
              </div>
            </div> -->
            <div class="payment-methods mt-3 border-top pt-4">
                <h4 class="mb-4">Get receipt via email</h4>
                <div class="mb-3">
                    <!-- <label for="exampleFormControlTextarea1" class="form-label">Email</label> -->
                    <input id="receipt-email" class="form-control form-control-lg" type="text" placeholder="Your email address" aria-label="default input example">
                </div>
            </div>
            <button id="send-receipt" class="btn btn-primary w-100 btn-lg rounded-1 mt-3">Get the receipt</button>
            <!-- <a href="index.html" class="btn btn-primary w-100 btn-lg rounded-pill mt-3">Get the receipt</a> -->
            <a href="{{ route('table.booking', ['id'=>$booking->store_id]) }}" class="btn btn-outline-primary w-100 btn-lg rounded-1 mt-3">Back to home</a>

            <!-- <p class="card-text smll-descrp">Spicy chicken patty topped with melted cheese slice, leafy lettuce,
              homemade pickle, crispy fresh onion, tomato and Burgerias special sauce on a potato bun.</p> -->

        </div>
    </div>
@endsection

@section('script')
    <script src="https://cdnjs.cloudflare.com/ajax/libs/rateYo/2.3.2/jquery.rateyo.min.js"></script>
    <script language="javascript">
        $(document).ready(function() {
            $("#rateYo").rateYo({
                precision: 2,
                fullStar: true,
                starWidth: "45px",
                normalFill: "#e7e4e4",
                spacing: "10px",
                "starSvg": `<svg xmlns="http://www.w3.org/2000/svg" version="1.1" xmlns:xlink="http://www.w3.org/1999/xlink" width="512" height="512" x="0" y="0" viewBox="0 0 49.94 49.94" style="enable-background:new 0 0 512 512" xml:space="preserve" class=""><g><path d="M48.856 22.73a3.56 3.56 0 0 0 .906-3.671 3.56 3.56 0 0 0-2.892-2.438l-12.092-1.757a1.58 1.58 0 0 1-1.19-.865L28.182 3.043a3.56 3.56 0 0 0-3.212-1.996 3.56 3.56 0 0 0-3.211 1.996L16.352 14c-.23.467-.676.79-1.191.865L3.069 16.622A3.56 3.56 0 0 0 .177 19.06a3.56 3.56 0 0 0 .906 3.671l8.749 8.528c.373.364.544.888.456 1.4L8.224 44.701a3.506 3.506 0 0 0 .781 2.904c1.066 1.267 2.927 1.653 4.415.871l10.814-5.686a1.619 1.619 0 0 1 1.472 0l10.815 5.686a3.544 3.544 0 0 0 1.666.417c1.057 0 2.059-.47 2.748-1.288a3.505 3.505 0 0 0 .781-2.904l-2.065-12.042a1.582 1.582 0 0 1 .456-1.4l8.749-8.529z"  opacity="1"  class=""></path></g></svg>`
            });
        });
        $(document).ready(function() {
            $("#send-receipt").click(function() {
                let email = $("#receipt-email").val().trim();
                let orderId = "{{ $booking->invoice_id }}";
                let emailRegex = /^[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,}$/;

                if (!email.match(emailRegex)) {
                    toast("Please enter a valid email address.");
                    return;
                }
                let $btn = $("#send-receipt");
                $btn.prop("disabled", true).text("Loading...");

                $.ajax({
                    url: "{{ route('send.tablereceipt') }}",
                    type: "POST",
                    data: {
                        _token: "{{ csrf_token() }}",
                        email: email,
                        order_id: orderId
                    },
                    success: function(response) {
                        toast(response.message);
                        $("#receipt-email").val("");
                        $btn.prop("disabled", false).text("Get the receipt");
                    },
                    error: function(response) {
                        toast(response.responseJSON.errors.email[0]);
                        $btn.prop("disabled", false).text("Get the receipt");
                    }
                });
            });
        });
        $(document).ready(function () {
            $("#submit-review").click(function (e) {
                e.preventDefault(); // Prevent form submission

                let rating = $("#rateYo").rateYo("option", "rating"); // Get the selected rating
                let review = $("#exampleFormControlTextarea1").val().trim(); // Get the review text
                let orderId = "{{ $booking->invoice_id }}"; // Get order ID

                if (rating === 0) {
                    toast("Please select a rating before submitting.");
                    return;
                }

                if (review.length < 5) {
                    toast("Please enter at least 5 characters in your review.");
                    return;
                }

                let $btn = $("#submit-review");
                $btn.prop("disabled", true).text("Submitting...");

                $.ajax({
                    url: "{{ route('table.review') }}", // Laravel route
                    type: "POST",
                    data: {
                        _token: "{{ csrf_token() }}",
                        order_id: orderId,
                        rating: rating,
                        review: review
                    },
                    success: function (response) {
                        toast(response.message);
                        $("#exampleFormControlTextarea1").val("");
                        $("#rateYo").rateYo("rating", 0); // Reset rating
                        $btn.prop("disabled", false).text("Submit Review and Rating");
                    },
                    error: function (response) {
                        toast("An error occurred. Please try again.");
                        $btn.prop("disabled", false).text("Submit Review and Rating");
                    }
                });
            });
        });
    </script>
@endsection