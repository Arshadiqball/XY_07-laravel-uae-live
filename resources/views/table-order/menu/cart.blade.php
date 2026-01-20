<div class="offcanvas-header">
    <!--<h5 class="offcanvas-title" id="offcanvasBottomCartLabel">Cart ({{ count($cart) }} items)</h5>-->
    <h5 class="offcanvas-title" id="offcanvasBottomCartLabel">Basket</h5>
    <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="Close"></button>
</div>

<div class="offcanvas-body">
    
    <div class="col-12">
                  <h5 class="card-title fs-5 fw-normal mb-4">{{ count($cart) }} Items</h5>
                </div>

    @forelse ($cart as $item)
        <!--<div class="card mb-2 shadow border border-0 rounded-top-4 rounded-bottom-0 overflow-hidden cart-item-{{$item->id}}" >-->
            <div class="row g-0 cart-item-{{$item->id}}">
                
                <div class="col-8">
                  <div class="d-flex flex-wrap justify-content-between h-100">
                      <div class="card-title-info d-flex justify-content-start gap-2 align-items-start w-100">
                         @foreach($item->cart_combos as $cm)
                            <!--<h6 class="bg-light rounded-circle mb-0" style="width: 20px; height: 20px; display: flex ; align-items: center; justify-content: center; font-size: 12px;">{{$cm->combo_quantity}} </h6>-->
                        @endforeach
                        <h5 class="card-title pro-title mb-0">{{ $item->product->product_name }}</h5>
                      </div>
                  </div>
                </div>
                <div class="col-4">
                  <img src="{{ $item->product->processed_default_image }}" class="card-img-top img-fluid rounded" alt="...">
                </div>
                <div class="col-12">
                  <div class="d-flex justify-content-start align-items-end gap-2 w-100">
                        
                        
    
                      <div class="cart-item">
                                <div class="quantity-changer d-flex align-items-center mb-1 justify-content-center">
                                    <button style="display: flex ; align-items: center; justify-content: center; border: 0 !important; background: transparent !important; color: #000 !important; width: 20px; height: 20px;" class="btn btn-outline-secondary  btn-sm me-3" onclick="removeCartItemforminusbutton({{$item->id}},{{ $item->product->id }})"><i class="bi bi-trash3"></i></button>
                                    <button style="display: flex ; align-items: center; justify-content: center; border: 0 !important; background: transparent !important; color: #000 !important; width: 20px; height: 20px;" class="btn btn-outline-secondary minus btn-sm me-1" ><i class="bi bi-dash-circle"></i></button>
                                    <input style="max-width: 18px; padding: 0; border: 0; background: transparent; text-align: center !important; font-size: 16px; width: 100%; height: auto !important; background-color: transparent; outline: none !important;" data-cart-id="{{ $item->id }}" data-id="{{ $item->product->id }}" type="number" value="{{ $item->quantity }}" min="1" class="form-control quantity text-center" readonly/>
                                    <button style=" display: flex ; align-items: center; justify-content: center; border: 0 !important; background: transparent !important; color: #000 !important; width: 20px; height: 20px;" class="btn btn-outline-secondary plus btn-sm"><i class="bi bi-plus-circle"></i></button>
                                </div>
                            </div>
    
                    <p class="price mt-1 text-black">AED <span class="fs-4 fw-bold me-1">{{ $item->product->sale_price }}</span></p>
    
                  </div>
                </div>
                <!--<div class="col-4">-->
                <!--    <img src="{{ $item->product->processed_default_image }}" class="card-img-top img-fluid" alt="...">-->
                <!--</div>-->
                <!--<div class="col-8">-->
                <!--    <div class="card-body">-->
                <!--        <div class="d-flex justify-content-between align-items-start">-->
                <!--            <div>-->
                <!--                <h5 class="card-title pro-title">{{ $item->product->product_name }}</h5>-->
                <!--                <span class="smll-rec fst-italic">{{ ['Non-Vegetarian', 'Vegetarian', 'Egg'][$item->product->is_veg] ?? 'Unknown' }}</span>-->
                                
                <!--                @foreach($item->cart_combos as $cm)-->
                <!--                <p>-->
                <!--                {{$cm->combo->foodHeading->name}} :--->
                <!--                {{$cm->combo_item->foodItem->name}} ( {{$cm->combo_item->extra_price}} AED x {{$cm->combo_quantity}} ) -->
                <!--                </p>-->
                                   
                <!--                @endforeach-->
                                
                <!--            </div>-->
                <!--            <button class="btn btn-sm pe-0" onclick="removeCartItem({{$item->id}})"><i class="bi bi-trash3"></i></button>-->
                <!--        </div>-->
                <!--        <div class="d-flex justify-content-between align-items-center">-->
                <!--            <p class="price">AED {{ $item->product->sale_price }}</p>-->

                <!--            <div class="cart-item">-->
                <!--                <div class="quantity-changer d-flex align-items-center">-->
                <!--                    <button class="btn btn-outline-secondary minus btn-sm me-1" ><i class="bi bi-dash"></i></button>-->
                <!--                    <input style="max-width: 45px;" data-cart-id="{{ $item->id }}" data-id="{{ $item->product->id }}" type="number" value="{{ $item->quantity }}" min="1" class="form-control quantity text-center" readonly/>-->
                <!--                    <button class="btn btn-outline-secondary plus btn-sm ms-1"><i class="bi bi-plus"></i></button>-->
                <!--                </div>-->
                <!--            </div>-->
                <!--        </div>-->
                <!--    </div>-->
                <!--</div>-->
            </div>
            <div class="col-12">
                <hr>
            </div>
            {{--<div class="d-flex align-items-center px-2 py-2 border-top" >
                <small>Etiam sodales diam sit amet convallis porta. Pellentesque ex felis, sagittis</small>
                <i class="bi bi-pencil-fill me-2"></i>
            </div>--}}
        <!--</div>-->
    @empty
        <div class="row g-0">Your cart is empty. </div>
    @endforelse
    @if(session()->get("order_type")!="drive")
        <!--<div class="mt-2 card shadow border border-0 rounded-top-3 rounded-bottom-3 overflow-hidden">-->
        <div class="mt-2 card border rounded-bottom-3">
            <div class="card-body">
                <h6 class="mb-2">Your Info</h6>
                <form id="cartForm" novalidate name="cartForm" method="post" action="">
                    <div class="mb-3">
                        <!--<label for="customer_name" class="form-label">Customer Name</label>-->
                        <input id="customer_name" name="customer_name" class="form-control form-control-lg" type="text" placeholder="Your name" aria-label="default input example" required value="{{ $customer_name }}">
                    </div>
                    <div class="mb-3">
                        <!--<label for="customer_phone" class="form-label">Mobile Number</label>-->
                        <input id="customer_phone" name="customer_phone" class="form-control form-control-lg phone" type="number" placeholder="Your mobile number" aria-label="default input example" required value="{{ $customer_phone }}" oninput="this.value = this.value.replace(/[^0-9]/g, '').slice(0, 10)">
                    </div>
                    <div class="mb-3">
                        <textarea id="special_request" name="special_request" class="form-control form-control-lg" placeholder="Any special request?" rows="3" style=" color: #000;"></textarea>
                    </div>
                    <button type="submit" class="btn btn-primary btn-lg rounded-pill px-4 d-none" id="submitCart">Submit</button>
                </form>
            </div>
        </div>
    @endif
    <!--<div class="mt-2 card shadow border border-0 rounded-top-3 rounded-bottom-3 overflow-hidden">-->
    <div class="mt-2 card border rounded-bottom-3">
        <div class="card-body">
            <h6 class="mb-2">Price Details</h6>
            <table class="table mb-0">
                <tbody>
                <tr>
                    <td scope="row">Sub Total</td>
                    <th class="text-end subtotal-text">AED {{ $total }}</th>
                </tr>
                {{--<tr>
                    <td scope="row">VAT</td>
                    <th class="text-end vat-text">AED 0.00</th>
                </tr>--}}
                <tr>
                    <td scope="row">Grand Total</td>
                    <th class="text-end total-text">AED {{ $total }}</th>
                </tr>
                </tbody>
            </table>

            <!-- <p class="card-text smll-descrp">Spicy chicken patty topped with melted cheese slice, leafy lettuce,
              homemade pickle, crispy fresh onion, tomato and Burgerias special sauce on a potato bun.</p> -->

        </div>
    </div>

</div>


<div class="offcanvas-header offcanvas-footer">

    <!--<div class="d-flex justify-content-between align-items-center w-100">-->
    <!--    <div>-->
    <!--        <span class="smll-rec fst-italic mb-0">Price</span>-->
    <!--        <h4 class="price total-text">AED {{ $total }}</h4>-->
    <!--    </div>-->

        <!-- Initial Add to Cart button -->
    <!--    @if(session()->get('order_type') =="drive")-->
    <!--        <a href="{{ route("add.vehicle", ["id"=>$id]) }}" class="btn btn-primary btn-lg rounded-1 px-4"><i class="bi bi-check-circle me-2"></i> Add Vehicle</a>-->
    <!--    @else-->
    <!--    <button type="button"  id="confirmButton" class="btn btn-primary btn-lg rounded-1 px-4"><i class="bi bi-check-circle me-2"></i> Confirm Order</button>-->
    <!--    @endif-->
    <!--</div>-->
    
    <div class="d-flex justify-content-between align-items-center w-100 flex-wrap gap-2">
          
          @if(session()->get('order_type') =="drive")
                <a href="{{ route("add.vehicle", ["id"=>$id]) }}" class="view-cart-btn btn btn-primary rounded-1 w-100 fw-bold text-sm d-flex justify-content-center align-items-center " >Add Vehicle</a>
            @else
            <!--<button  class="btn btn-primary btn-lg rounded-1 px-4"><i class="bi bi-check-circle me-2"></i> Confirm Order</button>-->
            <button type="button"  id="confirmButton" class="view-cart-btn btn btn-primary rounded-1 w-100 fw-bold text-sm d-flex justify-content-between align-items-center " >
                <div class="col-3 text-start"><b style="-webkit-filter: brightness(90%); filter: brightness(90%); background: #292a31; padding: 5px 8px; border-radius: 2px; text-align: center;">{{ count($cart) }}</b></div> 
                <div class="col-6 text-center"><span>Next: Checkout</span></div> 
                <div class="col-3 text-end"><span class="total-text">AED {{ $total }}</span></div>
              </button>
            @endif
          <button type="button" class="btn btn-transparent text-black border-0 btn-lg rounded-1 px-4 w-100 fs-6" data-bs-dismiss="offcanvas" aria-label="Close" >Back To Menu</button>
        </div>
</div>
