@extends('table-order.layout.table-order')
@section('content')
    <!--<header>-->
    <!--    <nav class="navbar navbar-expand-lg bg-body-tertiary">-->
    <!--        <div class="container-fluid">-->
    <!--            <a onclick="window.history.back()" class="btn btn-primary rounded-circle"><i class="bi bi-arrow-left"></i></a>-->
    <!--            <div>-->
    <!--                {{--<button type="button" class="btn btn-primary rounded-circle"><i class="bi bi-search"></i></button>-->
    <!--                <button type="button" class="btn btn-primary rounded-circle"><i class="bi bi-chat-left-dots"></i></button>-->
    <!--                <button type="button" data-bs-toggle="modal" data-bs-target="#langModal" class="btn btn-primary rounded-circle"><i class="bi bi-globe"></i></button>--}}-->
    <!--                <a href="{{ route('terms.and.conditions') }}" class="btn btn-primary rounded-circle"><i class="bi bi-info-circle"></i></a>-->
    <!--            </div>-->
    <!--        </div>-->
    <!--    </nav>-->
    <!--</header>-->

    <section>
        <!--<div class="container-fluid">-->
            <div class="banner-area">
                <img style="height: 160px;" src="{{ $logo }}" class="w-100 img-fluid object-fit-cover" alt="...">
            </div>
        <!--</div>-->
        
        <div class="container-fluid"> 
              <!--<div class="instore-table-details d-flex justify-content-between bg-white position-relative" style="top: -20px;">-->
              <!--  <span class="table-name">Table Booking</span>-->
                <!-- <a class="change-link link-dark link-underline-opacity-0" onclick="window.history.back()">Back</a> -->
              <!--</div>-->
              <div class="text-center text-lg-start" style="margin-top: -30px;">
                  <img src="{{ $logo_banners }}" width="80" height="80" class="mb-2 rounded-circle" style=" background: #fff; " alt="">
                </div>
                <h4 class="resto-name"> {{$store_data->name}} </h4>
                <div class="timings mb-2">
                  <span class="trigger-timing" data-bs-toggle="collapse" data-bs-target="#collapseExample" aria-expanded="false" aria-controls="collapseExample">
                    Open until {{ $closingTime ?? 'N/A' }} <i class="bi bi-chevron-down"></i>
                  </span>
                  <div class="collapse" id="collapseExample">
                    <table class="table table-borderless mt-2">
                      <tbody>
                       @php
                            $days = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'];
                        @endphp
                        @foreach($days as $day)
                            @php
                                $openTime = $restaurantTimings ? \Carbon\Carbon::parse($restaurantTimings->{strtolower($day) . '_open'})->format('h:i A') : 'N/A';
                                $closeTime = $restaurantTimings ? \Carbon\Carbon::parse($restaurantTimings->{strtolower($day) . '_close'})->format('h:i A') : 'N/A';
                            @endphp
                            <tr>
                                <td> {{ $day }} </td>
                                <td class="text-end"> {{ $openTime }} - {{ $closeTime }} </td>
                            </tr>
                        @endforeach
                      </tbody>
                    </table>
                  </div>
                </div>

                <p class="resto-desc"> {{$store_data->about_me}} </p>
            </div>
    </section>


    <section class="mt-4">
        <form name="bookingForm" id="bookingForm" method="post" action="{{ route('table.booking.store') }}">
            <div class="card shadow border border-0 rounded-top-3 rounded-bottom-3 overflow-hidden">
                <div class="card-body">

                    <div id="calendar-container">
                        <!-- Navigation Arrows -->
                        <div class="d-flex justify-content-between mb-3">
                            <button id="prev-button" class="arrow-button btn"><i class="bi bi-chevron-left"></i></button>
                            <div id="current-day"></div>
                            <button id="next-button" class="arrow-button btn"><i class="bi bi-chevron-right"></i></button>
                        </div>
                        <div id="days-container" class="days"></div>
                    </div>



                    <div class="d-flex justify-content-center mb-3 mt-4">
                        <h5 class="fs-5" id="selectedDay">06 December 2024</h5>
                    </div>

                    <div class="row g-2 schedule-slots">
                        @foreach($slot_list as $slot)
                            <div class="col-4">
                                <input type="radio" class="btn-check" name="slot" id="schedule1" autocomplete="off">
                                <label class="btn btn-outline-primary rounded-1 w-100 position-relative" for="schedule1">{{ $slot['slot_text'] }}</label>
                            </div>

                        @endforeach

                    </div>

                    <div class="mt-2 d-flex align-items-center justify-content-center">
                        <p class="me-3"><span class="me-2 d-inline-block rounded-circle" style="width: 15px; height: 15px; background: #d4d4d4;"></span>Not available</p>
                        <p><span class="border-primary border me-2 d-inline-block rounded-circle" style="width: 15px; height: 15px;"></span>Available</p>
                    </div>
                </div>
            </div>

            <div class="mt-2 card shadow border border-0 rounded-top-3 rounded-bottom-3 overflow-hidden">
                <div class="card-body">

                    <h5 class="mb-3">Persons</h5>
                    <div class="cart-item mb-4">
                        <div class="quantity-changer d-flex align-items-center">
                            <button type="button" class="btn btn-outline-secondary rounded-1 btn-lg minus me-1"><i class="bi bi-dash"></i></button>
                            <input  type="number" name="quantity" value="1" min="1" class="form-control  rounded-1 form-control-lg quantity text-center"/>
                            <button type="button" class="btn btn-outline-secondary rounded-1 btn-lg plus ms-1"><i class="bi bi-plus"></i></button>
                        </div>
                    </div>

                    <h5 class="mb-3">Where do you prefer?</h5>
                    <div class="d-flex justify-content-between row gx-2">
                        <div class="col">
                            <input type="radio" class="btn-check" name="table_position" value="1" id="option5" autocomplete="off">
                            <label class="btn btn-lg btn-outline-primary rounded-1 w-100 position-relative" for="option5">Indoor
                            </label>
                        </div>
                        <div class="col">
                            <input type="radio" class="btn-check" name="table_position" id="option6" value="2" autocomplete="off" checked>
                            <label class="btn btn-lg btn-outline-primary rounded-1 w-100 position-relative" for="option6">Outdoor
                            </label>
                        </div>
                    </div>
                </div>
            </div>

            <div class="mt-2 card shadow border border-0 rounded-top-3 rounded-bottom-3 overflow-hidden">
                <div class="card-body">
                    <h4 class="mb-3">Enter your details</h4>
                    <div class="mb-3">
                        <label for="name" class="form-label">Customer Name</label>
                        <input id="name" class="form-control form-control-lg" name="customer_name" type="text" placeholder="" aria-label="default input example">
                    </div>
                    <div class="mb-3">
                        <label for="mobile" class="form-label">Mobile Number</label>
                        <input id="mobile" class="form-control form-control-lg phone" name="customer_mobile" type="number" placeholder="" aria-label="default input example" oninput="this.value = this.value.replace(/[^0-9]/g, '').slice(0, 10)">
                    </div>
                    <div class="mb-3">
                        <label for="category" class="form-label">Email Address</label>
                        <input id="category" class="form-control form-control-lg" name="customer_email" type="text" placeholder="" aria-label="default input example">
                    </div>

                    <button type="submit" class="btn btn-primary w-100 btn-lg rounded-1 mt-4" id="confirmBookingBtn">Confirm Booking</button>
                </div>
            </div>
            @csrf
        </form>
    </section>

@endsection

@section('script')
    <script src="{{ asset('table/js/moment.min.js') }}"></script>
    <script src="{{ asset('table/js/jquery.validate.min.js') }}"></script>
    <script type="text/javascript" language="javascript">
        let currentDate = moment(); // Currently selected date
        document.addEventListener("DOMContentLoaded", () => {
            const daysContainer = document.getElementById("days-container");
            const currentDayElement = document.getElementById("current-day");
            const seleDate = document.getElementById("selectedDay");
            const prevButton = document.getElementById("prev-button");
            const nextButton = document.getElementById("next-button");



            // Render the calendar
            const renderCarousel = () => {
                daysContainer.innerHTML = ""; // Clear the container

                // Render 15 days (7 before, current day, 7 after)
                for (let i = -7; i <= 7; i++) {
                    const day = currentDate.clone().add(i, "days");
                    const dayElement = document.createElement("div");
                    dayElement.className = "day border border-primary text-primary d-flex flex-column p-2 rounded-1 mx-1";

                    const dayDate = document.createElement("span");
                    dayDate.className = "day-date w-100 fs-6";
                    dayDate.textContent = day.format("D"); // Day of the month

                    const dayName = document.createElement("span");
                    dayName.className = "day-name w-100";
                    dayName.textContent = day.format("ddd"); // Day name (Mon, Tue, etc.)

                    dayElement.appendChild(dayDate);
                    dayElement.appendChild(dayName);

                    dayElement.dataset.date = day.format("YYYY-MM-DD");

                    // Disable past days (less than today)
                    if (day.isBefore(moment(), "day")) {
                        dayElement.classList.add("disabled");
                        dayElement.style.pointerEvents = "none"; // Disable click interaction
                    } else if (day.isSame(currentDate, "day")) {
                        dayElement.classList.add("active");
                    }

                    // Add pointerdown event listener for selecting the day
                    dayElement.addEventListener("pointerdown", (e) => {
                        if (!dayElement.classList.contains("disabled")) {
                            currentDate = moment(dayElement.dataset.date);
                            renderCarousel(); // Re-render after selection
                        }
                    });

                    daysContainer.appendChild(dayElement);
                }

                // Update the current date display
                currentDayElement.textContent = currentDate.format("MMMM D, YYYY");
                seleDate.textContent = currentDate.format("MMMM D, YYYY");
                console.log(currentDate);
                $.ajax({
                    url: "{{ route('table.booking.slots') }}",
                    type: "POST",
                    data: {
                        _token: "{{ csrf_token() }}",
                        date: currentDate.format("YYYY-MM-DD"),
                        id: "{{ $id }}",
                    },
                    success: function (response) {
                        console.log(response);
                        $('.schedule-slots').html(response.data);
                        if (response.all_slots_booked == 0) {
                            toast("Fully booked! No slots are available.");
                            $('#confirmBookingBtn').prop('disabled', true);
                        }else{
                            $('#confirmBookingBtn').prop('disabled', false);
                        }
                        if (!response.data || response.data.trim() === "") {
                            toast("No slots are available.");
                            $('#confirmBookingBtn').prop('disabled', true);
                        }else{
                            $('#confirmBookingBtn').prop('disabled', false);
                        }
                        $('.schedule-slots input[type="radio"]').each(function () {
                            const slotTime = $(this).data('from'); // "14:00"
                            const now = new Date();
                            const [hours, minutes] = slotTime.split(':').map(Number);
                            const slotDate = new Date(now.getFullYear(), now.getMonth(), now.getDate(), hours, minutes);

                            if (slotDate < now) {
                                $(this).prop('disabled', true);
                                $(this).next('label').addClass('disabled text-muted');
                            }
                        });
                        
                    },


                });
            };

            // Previous and Next buttons for navigating days
            prevButton.addEventListener("click", () => {
                currentDate.subtract(1, "day"); // Move back one day
                renderCarousel(); // Re-render after updating the date
            });

            nextButton.addEventListener("click", () => {
                currentDate.add(1, "day"); // Move forward one day
                renderCarousel(); // Re-render after updating the date
            });

            // Initial render
            renderCarousel();
        });

        $(document).ready(function(){
            $("#bookingForm").validate({
                rules: {
                    customer_name: {
                        required: true,
                        minlength: 3
                    },
                    customer_mobile: {
                        required: true,
                        regex: /^\+?[0-9]+$/, // Custom regex validation for phone numbers
                        minlength: 9,
                        maxlength: 15
                    },
                    customer_email: {
                        required: true,
                        email: true
                    },
                    slot:{
                        required: true,
                    },
                    quantity:{
                        required: true,
                    },
                    table_position:{
                        required: true,
                    }
                },
                messages: {
                    table_position:{
                        required: "Please select a table position",
                    },
                    quantity:{
                        required: "Please enter Number of Persons",
                    },
                    slot:{
                        required: "Please select a slot",
                    },
                    customer_name: {
                        required: "Please enter your name",
                        minlength: "Name must be at least 3 characters long"
                    },
                    customer_mobile: {
                        required: "Please enter the mobile number.",
                        regex: "Mobile Number can only contain numbers and an optional leading '+'.",
                        minlength: "Phone number must be at least 9 digits.",
                        maxlength: "Phone number cannot exceed 15 digits.",
                    },
                    customer_email: {
                        required: "Please enter your email",
                        email: "Please enter a valid email address"
                    }
                },
                submitHandler: function (form) {

                    $(form).append('<input type="hidden" name="date" value="'+currentDate.format("YYYY-MM-DD")+'">');
                    $(form).append('<input type="hidden" name="store_id" value="{{ $id }}">');

                    // Gather form data
                    const formData = $(form).serialize();
                    console.log(formData);
                    // Send data via AJAX
                    $.ajax({
                        url: "{{ route('table.booking.store') }}", // Replace with your server URL
                        method: "POST",
                        data: formData,
                        success: function (response) {
                            console.log(response);
                            if(response.status == 'success'){
                                window.location.href = response.redirect_url;
                            } else{
                                alert(response.message);
                            }
                        },
                        error: function (xhr, status, error) {
                            console.log(xhr);
                            console.log(status);
                            console.log(error);
                            alert("An error occurred: " + error);
                        }
                    });
                    return false;
                }
            });

            $.validator.addMethod(
                'regex',
                function (value, element, regex) {
                    return this.optional(element) || regex.test(value);
                },
                'Invalid format.'
            );
        });
    </script>
@endsection