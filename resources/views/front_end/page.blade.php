<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{$page_heading}}</title>
    <!-- Bootstrap CSS -->
    
</head>
<body>

<!-- Navbar -->


<!-- Main Content -->
<div class="container mt-5">
    <div class="row">
        <div class="col-md-12">
            
            @if($lng == 'ar')
                {!!$data->desc_ar!!}
            @else
                {!!$data->desc_en!!}
            @endif
        </div>
        
    </div>
</div>



<!-- Bootstrap JS (with Popper for dropdowns, etc.) -->
</body>
</html>
