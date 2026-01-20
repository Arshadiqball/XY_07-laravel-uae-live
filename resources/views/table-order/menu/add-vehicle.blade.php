@extends('table-order.layout.table-order')
@section('content')
    <header>
        <nav class="navbar navbar-expand-lg bg-body-tertiary">
            <div class="container-fluid">
                <div class="d-flex align-items-center">
                    <a onclick="window.history.back()" class="btn btn-primary rounded-circle me-3"><i class="bi bi-arrow-left"></i></a>
                    <h3 class="mb-0">Add Vehicle</h3>
                </div>
            </div>
        </nav>
    </header>

    <div class="px-3 mt-4 mb-4">
        <p class="fs-6 text-center">Add car plate so you can be recognized by staff.</p>
        <div class="d-flex justify-content-center align-items-center">
            <input type="hidden" id="brandLogoPath" name="brandLogoPath">
            <input type="hidden" id="regionViewPath" name="regionViewPath">

            <img id="brandLogo" src="{{ asset("table/img/GMC-Logo.svg") }}" class="me-3" height="80px" width="80px" alt="" style="display: none;">
            <div class="numplate box-shadow d-flex justify-content-center align-items-center card flex-row">
                <span id="categoryView" style="background-color: #c61312;" class="categ text-white rounded-start h3 mb-0 fw-bold p-2">--</span>
                <img  id="regionView" src="{{ asset('table/img/abu-2503.png') }}" class="mx-2" height="30px" alt="">
                <span id="plateNoView" class="pnumber h3 mb-0 fw-bold p-2">----</span>
            </div>
        </div>
    </div>
    <form name="form-add-vehicle" id="form-add-vehicle" method="post" novalidate>
        <div class="mt-2 card shadow border border-0 rounded-top-3 rounded-bottom-3 overflow-hidden">
            <div class="card-body">
                <div class="mb-3 d-flex align-items-center" data-bs-toggle="offcanvas" data-bs-target="#offcanvasBrand" aria-controls="offcanvasBrand">
                    <label for="exampleFormControlTextarea1" class="form-label w-100 fs-5 fw-medium mb-0">Vehicle Brand</label>
                    <input class="form-control border-0 text-end" id="brandValue" name="brandValue" type="text" placeholder="Vehicle Brand" aria-label="default input example">
                    <i class="bi bi-chevron-right"></i>
                </div>
                <!-- <div class="mb-3 d-flex align-items-center" data-bs-toggle="offcanvas" data-bs-target="#offcanvasCountry" aria-controls="offcanvasCountry"> -->
                <div class="mb-3 d-flex align-items-center" >  
                   <label for="exampleFormControlTextarea1" class="form-label w-100 fs-5 fw-medium mb-0">Country</label>
                    <input class="form-control border-0 text-end" id="countryValue" name="countryValue" type="text" placeholder="Country" aria-label="default input example">
                    <i class="bi bi-chevron-right"></i>
                </div>

                <!-- <div class="mb-3 d-flex align-items-center" data-bs-toggle="offcanvas" data-bs-target="#offcanvasState" aria-controls="offcanvasState">
                    <label for="exampleFormControlTextarea1" class="form-label w-100 fs-5 fw-medium mb-0">State</label>
                    <input class="form-control border-0 text-end" id="stateValue" name="stateValue" type="text" placeholder="State" aria-label="default input example">
                    <i class="bi bi-chevron-right"></i>
                </div> -->
                <div class="mb-3 d-flex align-items-center" data-bs-toggle="offcanvas" data-bs-target="#offcanvasCity" aria-controls="offcanvasCity">
                    <label for="exampleFormControlTextarea1" class="form-label w-100 fs-5 fw-medium mb-0">City</label>
                    <input class="form-control border-0 text-end" id="cityValue"  name="cityValue" type="text" placeholder="City" aria-label="default input example">
                    <i class="bi bi-chevron-right"></i>
                </div>




                <div class="row mt-4">
                    <div class="col-5">
                        <div class="mb-3">
                            <label for="category" class="form-label">Category</label>
                            <input id="category" name="category" class="form-control form-control-lg" type="text" placeholder="Category" aria-label="default input example">
                        </div>
                    </div>
                    <div class="col-7">
                        <div class="mb-3">
                            <label for="plate_number" class="form-label">Plate Number</label>
                            <input id="plate_number" name="plate_number" class="form-control form-control-lg" type="number" placeholder="Plate Number" aria-label="default input example" >
                        </div>
                    </div>
                </div>


                <div class="mb-3">
                    <label for="customer_name" class="form-label">Customer Name</label>
                    <input id="customer_name" name="customer_name" class="form-control form-control-lg" type="text" placeholder="Customer Name" aria-label="default input example">
                </div>
                <div class="mb-3">
                    <label for="mobile" class="form-label">Mobile Number</label>
                    <input id="mobile" name="mobile" class="form-control form-control-lg phone" type="number" placeholder="Mobile Number" aria-label="default input example" oninput="this.value = this.value.replace(/[^0-9]/g, '').slice(0, 10)">
                </div>
                <div class="mb-3">
                        <textarea id="special_request" name="special_request" class="form-control form-control-lg" placeholder="Any special request?" rows="3" style=" color: #000;"></textarea>
                    </div>
                <button type="submit" id="saveVehicleButton" name="saveVehicleButton" class="btn btn-primary w-100 btn-lg rounded-1 mt-3">Confirm</button>
            </div>
        </div>
    </form>



    <div class="offcanvas offcanvas-bottom" tabindex="-1" id="offcanvasBrand" aria-labelledby="offcanvasBrandLabel">
        <div class="offcanvas-header align-items-baseline">
            <div>
                <h5 class="offcanvas-title" id="offcanvasBrandLabel">Select Vehicle Brand</h5>
                <!-- <small>You can pay for your share by selecting one of the options shown below.</small> -->
            </div>
            <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="Close"></button>
        </div>
        <div class="offcanvas-body">
            <input type="text" class="form-control mb-3 " id="brandSearch" placeholder="Search Brand...">
            <ul class="list-group" id="brandList">
                @foreach($vehicleBrand as $brand)
                    <li class="list-group-item list-group-item-action" data-bs-dismiss="offcanvas" data-value="{{$brand->id}}" data-logo="{{ asset($brand->image) }}">{{ $brand->name }}</li>
                @endforeach
            </ul>
        </div>
    </div>



    <!-- Country -->
    <div class="offcanvas offcanvas-bottom" tabindex="-1" id="offcanvasCountry" aria-labelledby="offcanvasCountryLabel">
        <div class="offcanvas-header align-items-baseline">
            <div>
                <h5 class="offcanvas-title" id="offcanvasCountryLabel">Select Country</h5>
                <!-- <small>You can pay for your share by selecting one of the options shown below.</small> -->
            </div>
            <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="Close"></button>
        </div>
        <div class="offcanvas-body">
            <input type="text" class="form-control mb-3 d-none" id="countrySearch" placeholder="Search Country...">
            <ul class="list-group" id="countryList">
            
                <!-- @foreach($countries as $country)
                    <li class="list-group-item list-group-item-action" data-bs-dismiss="offcanvas" data-value="{{ $country->id }}">{{ $country->name }}</li>
                @endforeach -->
                 @foreach($countries->sortBy('name') as $country)
                    @if(strtolower($country->name) == 'united arab emirates')
                        <li class="list-group-item list-group-item-action active" data-bs-dismiss="offcanvas" data-value="{{ $country->id }}">{{ $country->name }}</li>
                    @endif
                @endforeach

                @foreach($countries->sortBy('name') as $country)
                    @if(strtolower($country->name) != 'united arab emirates')
                        <li class="list-group-item list-group-item-action d-none" data-bs-dismiss="offcanvas" data-value="{{ $country->id }}">{{ $country->name }}</li>
                    @endif
                @endforeach
            </ul>
        </div>
    </div>


    <!-- State -->
    <!-- <div class="offcanvas offcanvas-bottom" tabindex="-1" id="offcanvasState" aria-labelledby="offcanvasStateLabel">
        <div class="offcanvas-header align-items-baseline">
            <div>
                <h5 class="offcanvas-title" id="offcanvasStateLabel">Select State</h5>
                
            </div>
            <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="Close"></button>
        </div>
        <div class="offcanvas-body">
            <input type="text" class="form-control mb-3" id="stateSearch" placeholder="Search State...">
            <ul class="list-group" id="stateList">

                {{--@foreach($countries as $country)
                    <li class="list-group-item list-group-item-action" data-bs-dismiss="offcanvas" data-value="{{ $country->id }}">{{ $country->name }}</li>
                @endforeach--}}
            </ul>
        </div>
    </div> -->


    <div class="offcanvas offcanvas-bottom" tabindex="-1" id="offcanvasCity" aria-labelledby="offcanvasCityLabel">
        <div class="offcanvas-header align-items-baseline">
            <div>
                <h5 class="offcanvas-title" id="offcanvasCityLabel">Select City</h5>
                <!-- <small>You can pay for your share by selecting one of the options shown below.</small> -->
            </div>
            <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="Close"></button>
        </div>
        <div class="offcanvas-body">
            <input type="text" class="form-control mb-3 d-none" id="citySearch" placeholder="Search City...">
            <ul class="list-group" id="cityList">
            </ul>
        </div>
    </div>





@endsection

@section('script')
    <script src="{{ asset('table/js/jquery.validate.min.js') }}"></script>
    <script language="javascript">

           function setupSearch(inputId, listId) {
                const searchInput = document.getElementById(inputId);
                const listItems = document.querySelectorAll(`#${listId} li`);

                searchInput.addEventListener("input", function () {
                    const filter = searchInput.value.toLowerCase();
                    listItems.forEach(item => {
                        const text = item.textContent.toLowerCase();
                        item.style.display = text.includes(filter) ? "block" : "none";
                    });
                });
            }
            function setupSearchcountry(inputId, listId) {
                const searchInput = document.getElementById(inputId);
                const list = document.getElementById(listId);
                const listItems = Array.from(list.querySelectorAll("li"));

                searchInput.addEventListener("input", function () {
                    const filter = searchInput.value.toLowerCase();
                    listItems.forEach(item => {
                        const text = item.textContent.toLowerCase();
                        item.style.display = text.includes(filter) ? "block" : "none";
                    });

                    // Ensure "United Arab Emirates" stays at the top
                    const uaeItem = listItems.find(item => item.textContent.trim().toLowerCase() === "united arab emirates");
                    if (uaeItem) {
                        list.prepend(uaeItem);
                        uaeItem.style.display = "block"; // Ensure it's always visible
                    }
                });
            }

            setupSearch("brandSearch", "brandList");
            setupSearchcountry("countrySearch", "countryList");
           // setupSearch("stateSearch", "stateList");
            setupSearch("citySearch", "cityList");

        const brandList    = document.getElementById('brandList');
        const brandInput   = document.getElementById('brandValue');

        const countryList  = document.getElementById('countryList');
        const countryInput = document.getElementById('countryValue');

        // const stateList    = document.getElementById('stateList');
        // const stateInput   = document.getElementById('stateValue');

        const cityList = document.getElementById('cityList');
        const cityInput = document.getElementById('cityValue');
        const brandLogo  = document.getElementById('brandLogo');
        const regionView  = document.getElementById('regionView');

        

        let brandValue     = '';
        let countryValue   = '';
        let stateValue     = '';
        let cityValue      = '';
        let plateNumberValue = '';



        // Add a click event listener to the list
        brandList.addEventListener('click', function (event) {
            if (event.target && event.target.nodeName === 'LI') {
                // Remove 'active' class from all list items
                const listItems = brandList.querySelectorAll('li');
                listItems.forEach(item => item.classList.remove('active'));

                // Add 'active' class to the clicked item
                event.target.classList.add('active');

                // Set the input field's value to the clicked list item's text
                brandInput.value = event.target.textContent.trim();
                console.log(brandInput.value);

                // Get the 'data-value' attribute of the clicked item
                const dataValue = event.target.getAttribute('data-value');

                // Set the input field's value to the 'data-value' attribute
                brandValue = dataValue;

                // Log the value to the console
                console.log(dataValue);
                const logoSrc = event.target.getAttribute('data-logo');
                document.getElementById('brandLogoPath').value = logoSrc;
                if (logoSrc) {
                    brandLogo.src = logoSrc;
                    brandLogo.style.display = "block"; // Show the image
                }

            }
        });


        countryList.addEventListener('click', function (event) {
           if (event.target && event.target.nodeName === 'LI') {
             
                const listItems = countryList.querySelectorAll('li');
                listItems.forEach(item => item.classList.remove('active'));

                
                event.target.classList.add('active');

                
                countryInput.value = event.target.textContent.trim();

                console.log(countryInput.value);
                const dataValue = event.target.getAttribute('data-value');

                // Set the input field's value to the 'data-value' attribute
                countryValue = dataValue;

                // Log the value to the console
                console.log(dataValue);
                $.ajax({
                url: "{{ url('cities') }}/"+countryValue,
                    type: "GET",
                    success: function (response) {
                        console.log(response);
                        cityList.innerHTML = response.citiesData;
                        setupSearch("citySearch", "cityList");
                        
                    }
                });
            }
        });
        cityList.addEventListener('click', function (event) {
            if (event.target && event.target.nodeName === 'LI') {
                // Remove 'active' class from all list items
                const listItems = cityList.querySelectorAll('li');
                listItems.forEach(item => item.classList.remove('active'));

                // Add 'active' class to the clicked item
                event.target.classList.add('active');

                // Set the input field's value to the clicked list item's text
                cityInput.value = event.target.textContent.trim();
                console.log(cityInput.value);

                const dataValue = event.target.getAttribute('data-value');
                cityValue = dataValue;
                const logoSrc = event.target.getAttribute('data-image');
                document.getElementById('regionViewPath').value = logoSrc;
                if (logoSrc) {
                    regionView.src = logoSrc;
                    regionView.style.display = "block"; // Show the image
                }

                // Log the value to the console
                console.log("Selected City ID:", cityValue);
            }
        });
        const plateInput = document.getElementById('plate_number');
        const plateNoView = document.getElementById('plateNoView');

        plateInput.addEventListener('input', function () {
            // Update the span with the input value
            plateNoView.textContent = plateInput.value || '----'; // Show default if empty
        });
        const categoryInput = document.getElementById('category');
        const categoryView = document.getElementById('categoryView');

        categoryInput.addEventListener('input', function () {
            // Update the span with the input value
            categoryView.textContent = categoryInput.value || '----'; // Show default if empty
        });

        


        // stateList.addEventListener('click', function (event) {
        //     if (event.target && event.target.nodeName === 'LI') {
        //         // Remove 'active' class from all list items
        //         const listItems = brandList.querySelectorAll('li');
        //         listItems.forEach(item => item.classList.remove('active'));

        //         // Add 'active' class to the clicked item
        //         event.target.classList.add('active');

        //         // Set the input field's value to the clicked list item's text
        //         stateInput.value = event.target.textContent.trim();
        //         console.log(stateInput.value);

        //         // Get the 'data-value' attribute of the clicked item
        //         const dataValue = event.target.getAttribute('data-value');

        //         // Set the input field's value to the 'data-value' attribute
        //         stateValue = dataValue;

        //         // Log the value to the console
        //         console.log(dataValue);
        //         $.ajax({
        //             url: "{{ url('cities') }}/"+stateValue,
        //             type: "GET",
        //             success: function (response) {
        //                 console.log(response);
        //                 cityList.innerHTML = response.citiesData;
        //             }
        //         })
        //     }
        // });


        // cityList.addEventListener('click', function (event) {
        //     if (event.target && event.target.nodeName === 'LI') {
        //         // Remove 'active' class from all list items
        //         const listItems = cityList.querySelectorAll('li');
        //         listItems.forEach(item => item.classList.remove('active'));

        //         // Add 'active' class to the clicked item
        //         event.target.classList.add('active');

        //         // Set the input field's value to the clicked list item's text
        //         cityInput.value = event.target.textContent.trim();

        //         const dataValue = event.target.getAttribute('data-value');

        //         // Set the input field's value to the 'data-value' attribute
        //         cityValue = dataValue;
        //     }
        // });

        $(document).ready(function () {
            $("#form-add-vehicle").validate({
                rules: {
                    brandValue: {
                        required: true,
                    },
                    countryValue: {
                        required: true,

                    },
                    // stateValue: {
                    //     required: true,

                    // },
                    cityValue: {
                        required: true,

                    },
                    category: {
                        required: true,
                        minlength: 1
                    },
                    plate_number: {
                        required: true,
                        // minlength: 4
                    },
                    customer_name: {
                        required: true,
                        minlength: 3
                    },
                    mobile: {
                        required: true,
                        regex: /^\+?[0-9]+$/, // Custom regex validation for phone numbers
                        minlength: 10,
                        maxlength: 15
                    }
                },
                messages: {
                    brandValue: {
                        required: "Please enter the vehicle brand.",

                    },
                    countryValue: {
                        required: "Please select a country.",

                    },
                    // stateValue: {
                    //     required: "Please select a state.",

                    // },
                    cityValue: {
                        required: "Please select a city.",

                    },
                    categoryValue: {
                        required: "Please enter category.",
                        minlength: "Category must be at least 1 characters long."
                    },
                    plate_number: {
                        required: "Please enter the plate number.",
                       // minlength: "Plate number must be at least 4 digit."
                    },
                    customer_name: {
                        required: "Please enter the customer name.",
                        minlength: "Name must be at least 3 characters long."
                    },
                    mobile: {
                        required: "Please enter the mobile number.",
                        regex: "Mobile Number can only contain numbers and an optional leading '+'.",
                        minlength: "Phone number must be at least 10 digits.",
                        maxlength: "Phone number cannot exceed 15 digits.",
                    }
                },
                submitHandler: function (form) {
                    //let formData = new FormData(form);
                    // Perform actions on successful validation
                    const formData = {
                        brandValue: brandValue,
                        countryValue: countryValue,
                       // stateValue: stateValue,
                        cityValue: cityValue,
                        categoryValue: $("#category").val(),
                        plate_number: $("#plate_number").val(),
                        customer_name: $("#customer_name").val(),
                        mobile: $("#mobile").val(),
                        special_request: $("#special_request").val(),
                        brandLogoPath: $("#brandLogoPath").val(),
                        regionViewPath: $("#regionViewPath").val(),
                        
                    };
                    $.ajax({
                        url: "{{ route("save.vehicle") }}", // Replace with your backend endpoint
                        type: "POST",
                        data: formData,
                        dataType: "json",
                        headers: {
                            'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                        },
                        success: function (response) {
                            // Handle success response
                            if (response.status === "success") {
                                window.location.href= response.redirectURL;

                            } else {
                                alert("An error occurred: " + response.message);
                            }
                        },
                        error: function (xhr, status, error) {
                            // Handle error response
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


           
    const activeCountry = document.querySelector('#countryList li.active');
    if (activeCountry) {
        // Manually trigger the click event on the active item
        activeCountry.click();
    }




            

            
        });
    </script>
@endsection


