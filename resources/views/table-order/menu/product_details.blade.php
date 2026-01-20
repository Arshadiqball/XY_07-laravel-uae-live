
    <!--<div class="offcanvas-header">-->
    <!--    <h5 class="offcanvas-title" id="offcanvasBottomLabel">Dishes Details</h5>-->
    <!--    <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="Close"></button>-->
    <!--  </div>-->
      
      <div class="offcanvas-body  px-0 pt-0">
          <button type="button" class="custom-back-arrow-sticky d-flex align-items-center position-absolute border-0 fs-5 py-2 z-2 px-3 shadow-md right-0 end-0 bg-white rounded-circle me-4 mt-3" data-bs-dismiss="offcanvas" aria-label="Close">
          <i class="bi bi-arrow-left"></i></button>
        <input type="hidden" name="product_id" value="{{$food->id}}">

        <div class="card shadow border border-0 rounded-top-4 rounded-bottom-0 overflow-hidden">
          <img src="{{ $food->processed_default_image }}" class="card-img-top img-fluid" alt="...">
          <div class="card-body">
              <h3 class="card-title pro-title mb-2">{{$food->product_name}}</h3>
              <!--<span class="smll-rec fst-italic">{{ ['Non-Vegetarian', 'Vegetarian', 'Egg'][$food->is_veg] ?? 'Unknown' }}</span>-->
              <p class="card-text smll-descrp">{{$food->description}}</p>
              <!-- <p class="card-text smll-descrp fst-italic mt-2">Delightful combination of onion, capsicum, tomato & grilled mushroom</p> -->
                <!-- <p class="card-text smll-descrp fst-italic mt-2 link-underline-primary">Allergens </p> -->
              <!-- <p class="price">AED 30.00</p> -->
          </div>
        </div>
        
       @if($food->foodProductCombo->count() > 0)
    <div class="card custom-card-shadow border border-0 rounded-top-3 rounded-bottom-3 overflow-hidden">
        <div class="card-body p-0">
            @foreach($food->foodProductCombo as $addon)
                <div class="accordion rounded-0" id="accordionExample{{$addon->id}}">
                    <div class="accordion-item rounded-0 border-0 min-max-selector"
                         data-addon-required="{{$addon->is_required??0}}"
                         data-addon-id="{{$addon->id}}" 
                         data-min-select="{{$addon->min_select}}" 
                         data-max-select="{{$addon->max_select}}">
                        <h2 class="accordion-header rounded-0">
                            <button class="accordion-button bg-body-tertiary-custm rounded-0" type="button" 
                                    data-bs-toggle="collapse" 
                                    data-bs-target="#collapseOne{{$addon->id}}" 
                                    aria-expanded="true" 
                                    aria-controls="collapseOne{{$addon->id}}">
                                {{$addon->foodHeading->name}}
                            </button>
                        </h2>

                        @if($addon->min_select > 0 || $addon->max_select > 0)
                            <p style="color:red;" class="min-max-select-error" data-addon-error="{{$addon->id}}">
                                Please select 
                                @if($addon->min_select > 0) at least {{$addon->min_select}} @endif
                                @if($addon->max_select > 0) and at most {{$addon->max_select}} @endif item(s).
                            </p>
                        @endif

                        <div id="collapseOne{{$addon->id}}" class="accordion-collapse collapse show" 
                             data-bs-parent="#accordionExample{{$addon->id}}">
                            <div class="accordion-body">
                                @foreach($addon->combo_items_without_sub_titles as $combo)
                                    <div class="form-check mb-2 ps-0">
                                        <label class="form-check-label row-checks-horz" for="flexCheckDefault{{$combo->id}}">
                                            @if($addon->max_select > 1)
                                                <input type="checkbox" class="form-check-input min-max-item"
                                                       name="add_ons[{{$combo->food_product_combo_id}}][]" 
                                                       value="{{$combo->id}}" 
                                                       id="flexCheckDefault{{$combo->id}}"
                                                       data-group="{{$addon->id}}"
                                                       @if(isset($food_product_item_ids[$combo->food_product_combo_id]) && in_array($combo->id,$food_product_item_ids[$combo->food_product_combo_id])) 
                                                        checked
                                                        @else
                                                            @if($combo->is_default == 1 && empty($current_item_data)) checked @endif
                                                        @endif>
                                            @else
                                                <input type="radio" class="form-check-input min-max-item"
                                                       name="add_ons[{{$combo->food_product_combo_id}}][]" 
                                                       value="{{$combo->id}}" 
                                                       id="flexCheckDefault{{$combo->id}}"
                                                       data-group="{{$addon->id}}"
                                                        @if(isset($food_product_item_ids[$combo->food_product_combo_id]) && in_array($combo->id,$food_product_item_ids[$combo->food_product_combo_id])) 
                                                        checked
                                                        @else
                                                            @if($combo->is_default == 1 && empty($current_item_data)) checked @endif
                                                        @endif>
                                            @endif
                                            <span class="checkmark"></span>
                                            <div class="d-flex justify-content-between">
                                                <div>
                                                    <span>{{$combo->foodItem->name}}</span>
                                                </div>
                                                <div>
                                                    @if($combo->extra_price > 0)
                                                        <span>+AED {{$combo->extra_price}}</span>
                                                    @endif
                                                </div>
                                            </div>
                                        </label>
                                    </div>
                                @endforeach
                            </div>
                        </div>

                        <!-- Error messages for validation -->
                        <p class="text-danger d-none validation-error min-error" id="min-error-{{$addon->id}}">
                            You must select at least {{$addon->min_select}} item(s).
                        </p>
                        <p class="text-danger d-none validation-error max-error" id="max-error-{{$addon->id}}">
                            You can select at most {{$addon->max_select}} item(s).
                        </p>
                        @if($addon->min_select == 0  && $addon->is_required == 1) 
                        <p class="text-danger d-none validation-error req-error" id="req-error-{{$addon->id}}">
                            Please select atleast one item
                        </p>
                        @endif
                    </div>
                </div>
            @endforeach
        </div>
    </div> 
@endif
        <!--<div class="mt-2 card shadow border border-0 rounded-top-3 rounded-bottom-3 overflow-hidden">-->
        <!--  <div class="card-body">-->
        <!--    <div class="mb-3">-->
        <!--      <label for="exampleFormControlTextarea1" class="form-label">Note</label>-->
        <!--      <textarea class="form-control" name="spl_note" placeholder="Add your special requests" id="exampleFormControlTextarea1" rows="4"></textarea>-->
        <!--    </div>-->
        <!--  </div>-->
        <!--</div>-->

      </div>
      <div class="offcanvas-header offcanvas-footer flex-wrap">

        <!--<div>-->
        <!--  <span class="smll-rec fst-italic mb-0">Price</span>-->
        <!--  <h4 class="price">AED {{$food->sale_price}}</h4>-->
        <!--</div>-->
        
        <div class="d-flex justify-content-between align-items-center w-100">


          <div class="cart-item me-3 d-flex align-items-center">
              <button style="display: flex ; align-items: center; justify-content: center; border: 0 !important; background: transparent !important; color: #000 !important; width: 24px; height: 31px; font-size: 18px;" class="btn btn-outline-secondary  btn-sm me-1" onclick="removeFromCart(event,{{ $food->id }})"><i class="bi bi-trash3"></i></button>
            <div class="quantity-changer d-flex align-items-center">
              <button type="button" class="circle-btn btn btn-outline-secondary minus me-1 p-1 rounded-circle"><i class="bi bi-dash"></i></button>
              <input style="max-width: 30px; min-width: 30px;"  type="number" name="quantity" value="{{ $quantityInCart > 0 ? $quantityInCart : 1 }}" min="1" class="form-control quantity text-center border-0 p-0 fs-3" readonly/>
              <button type="button" class="circle-btn btn btn-outline-secondary plus ms-1 p-1 rounded-circle"><i class="bi bi-plus"></i></button>
            </div>
          </div>

          <!-- Initial Add to Cart button -->
          @if ($isClosed)
          
            <button type="button" id="liveToastBtn" class="main-action-btn btn btn-lg rounded-1 px-4 fs-6 w-100 btn-secondary" onclick="showClosedAlertdetail()">
            Add for AED {{$food->sale_price}}
            </button>
        @else
          <button type="submit" id="liveToastBtn"  class="main-action-btn btn btn-primary btn-lg rounded-1 px-4 fs-6 w-100" >Add for AED {{$food->sale_price}}</button>
          @endif
          <!-- Quantity controls -->
          <!-- <div id="quantityControls" class="quantity-controls">
              <button id="decrease" class="btn btn-outline-secondary me-1"><i class="bi bi-dash"></i></button>
              <input style="max-width: 80px;" id="quantity" type="number" value="1" class="form-control text-center">
              <button id="increase" class="btn btn-outline-secondary ms-1"><i class="bi bi-plus"></i></button>
          </div> -->
        </div>
      </div>

      <script>
function showClosedAlertdetail() {
    
    toast("We’re currently closed and unable to take orders at this time.");
}
$(document).on('hidden.bs.offcanvas', function () {
    $('.offcanvas-backdrop').remove(); 
    $('body').css('overflow', 'auto');
    $('body').removeClass('offcanvas-open'); 
});


</script>