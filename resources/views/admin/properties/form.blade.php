@extends('admin.layouts.app')

@section('title', $property->exists ? 'Edit Property' : 'Add New Property')
@section('page_title', $property->exists ? 'Edit: ' . $property->title : '+ Add New Property')

@section('content')
@if($property->exists)
<div class="mb-5 bg-white border border-slate-200 rounded-2xl p-4 flex flex-wrap items-center justify-between gap-3 shadow-sm">
    <div class="text-sm text-slate-600">
        <span class="font-bold text-[#0d1b2a]">Editing Property #{{ $property->id }}:</span> {{ $property->title }}
    </div>
    <div class="flex flex-wrap gap-2">
        <a href="{{ route('admin.properties.create') }}" class="px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-bold transition">+ Add Another Property</a>
        <a href="{{ route('properties.show', $property->slug) }}" target="_blank" class="px-4 py-2 rounded-xl bg-cyan-50 hover:bg-cyan-100 text-cyan-800 border border-cyan-200 text-sm font-bold transition">View Live &nearr;</a>
        <a href="{{ route('admin.properties.index') }}" class="px-4 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-sm font-bold transition">&larr; All Properties</a>
    </div>
</div>
@endif

<form id="propertyMainForm" action="{{ $property->exists ? route('admin.properties.update', $property) : route('admin.properties.store') }}"
      method="POST" enctype="multipart/form-data" class="grid lg:grid-cols-12 gap-6 items-start">
    @csrf
    @if($property->exists) @method('PUT') @endif

    @if(\App\Support\Analytics::settings()['location_enabled'])
    <div class="lg:col-span-12 bg-white rounded-2xl border border-slate-200 p-5 shadow-sm">
        <h2 class="rnr-admin-heading font-extrabold text-[#0d1b2a] border-b border-slate-100 pb-2 mb-4">Verified Location Coordinates, Sector &amp; Area</h2>
        <div class="grid sm:grid-cols-2 lg:grid-cols-4 gap-4">
            @foreach(['latitude'=>'Latitude (e.g. 28.5355)','longitude'=>'Longitude (e.g. 77.3910)','sector'=>'Sector / Zone','area_sqft'=>'Area (Sq.Ft numeric)'] as $field=>$ph)
            <div>
                <label class="block text-sm font-bold text-slate-700 mb-1.5">{{ ucfirst(str_replace('_',' ',$field)) }}</label>
                <input name="{{ $field }}" value="{{ old($field,$property->$field) }}" placeholder="{{ $ph }}" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-[15px] focus:border-cyan-500 outline-none">
            </div>
            @endforeach
        </div>
        <p class="text-xs text-slate-500 mt-2">Enter verified coordinates only; leave unknown values blank.</p>
    </div>
    @endif

    <!-- LEFT 8 COLS: MAIN PROPERTY DETAILS -->
    <div class="lg:col-span-8 space-y-6">

        <!-- Section 1: Identity & Location -->
        <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-sm space-y-4">
            <h2 class="rnr-admin-heading font-extrabold text-[#0d1b2a] border-b border-slate-100 pb-2.5">1. Basic Project Details</h2>

            <div>
                <label class="block text-base font-bold text-slate-700 mb-1.5">Property Title * <span class="font-normal text-slate-400">(e.g. Elan Town Centre Sector 67 Gurugram)</span></label>
                <input type="text" name="title" value="{{ old('title', $property->title) }}" required
                       class="w-full px-4 py-3 rounded-xl border border-slate-300 text-base font-medium focus:border-cyan-500 outline-none">
            </div>

            <div class="grid sm:grid-cols-3 gap-4">
                <div>
                    <label class="block text-sm font-bold text-slate-700 mb-1.5">City *</label>
                    <select name="city_id" required class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-[15px] bg-white outline-none">
                        @foreach($cities as $c)
                            <option value="{{ $c->id }}" {{ old('city_id', $property->city_id) == $c->id ? 'selected' : '' }}>{{ $c->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-bold text-slate-700 mb-1.5">Property Type *</label>
                    <select name="category" required class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-[15px] bg-white outline-none">
                        <option value="commercial" {{ old('category', $property->category) === 'commercial' ? 'selected' : '' }}>Commercial</option>
                        <option value="residential" {{ old('category', $property->category) === 'residential' ? 'selected' : '' }}>Residential</option>
                        <option value="studio" {{ old('category', $property->category) === 'studio' ? 'selected' : '' }}>Studio Suites</option>
                        <option value="pg" {{ old('category', $property->category) === 'pg' ? 'selected' : '' }}>PG / Co-living</option>
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-bold text-slate-700 mb-1.5">Listing Type *</label>
                    <select name="listing_status" required class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-[15px] bg-white outline-none">
                        <option value="for_sale" {{ old('listing_status', $property->listing_status) === 'for_sale' ? 'selected' : '' }}>For Sale</option>
                        <option value="for_rent" {{ old('listing_status', $property->listing_status) === 'for_rent' ? 'selected' : '' }}>For Rent</option>
                        <option value="pg" {{ old('listing_status', $property->listing_status) === 'pg' ? 'selected' : '' }}>PG / Paying Guest</option>
                        <option value="new_launch" {{ old('listing_status', $property->listing_status) === 'new_launch' ? 'selected' : '' }}>New Launch</option>
                        <option value="ready_to_move" {{ old('listing_status', $property->listing_status) === 'ready_to_move' ? 'selected' : '' }}>Ready to Move</option>
                        <option value="for_lease" {{ old('listing_status', $property->listing_status) === 'for_lease' ? 'selected' : '' }}>Pre-Leased / Lease</option>
                    </select>
                </div>
            </div>

            <div class="grid sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-bold text-slate-700 mb-1.5">Sector / Exact Locality</label>
                    <input type="text" name="locality" value="{{ old('locality', $property->locality) }}" placeholder="e.g. Sector 67, Main Sohna Road"
                           class="w-full px-4 py-2.5 rounded-xl border border-slate-300 text-[15px] outline-none">
                </div>
                <div>
                    <label class="block text-sm font-bold text-slate-700 mb-1.5">Builder / Developer Name</label>
                    <input type="text" name="builder_name" value="{{ old('builder_name', $property->builder_name) }}" placeholder="e.g. Elan Group, M3M India, Godrej Properties"
                           class="w-full px-4 py-2.5 rounded-xl border border-slate-300 text-[15px] outline-none">
                </div>
            </div>
        </div>

        <!-- Section 2: Pricing & Specifications -->
        <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-sm space-y-4">
            <h2 class="rnr-admin-heading font-extrabold text-[#0d1b2a] border-b border-slate-100 pb-2.5">2. Pricing, Sizes &amp; Project Specs</h2>

            <div class="grid sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-bold text-slate-700 mb-1.5">Display Price * <span class="font-normal text-slate-400">(Shown on cards, e.g. ₹70 Lakh*)</span></label>
                    <input type="text" name="price_display" id="fPriceDisp" value="{{ old('price_display', $property->price_display ?: 'On Request') }}" required
                           class="w-full px-4 py-2.5 rounded-xl border border-slate-300 text-[15px] outline-none">
                </div>
                <div>
                    <label class="block text-sm font-bold text-slate-700 mb-1.5">Numeric Price in INR <span class="font-normal text-slate-400">(Used for Budget Filters)</span></label>
                    <input type="text" inputmode="numeric" name="price_numeric" id="fPriceNum" value="{{ old('price_numeric', $property->price_numeric) }}" placeholder="e.g. 7000000"
                           class="w-full px-4 py-2.5 rounded-xl border border-slate-300 text-[15px] outline-none">
                    <div class="flex flex-wrap gap-1.5 mt-2">
                        <button type="button" onclick="setPrice(3500000,'₹35 Lakh*')" class="px-2.5 py-1 bg-slate-100 hover:bg-cyan-100 text-xs font-bold rounded">35L</button>
                        <button type="button" onclick="setPrice(5000000,'₹50 Lakh*')" class="px-2.5 py-1 bg-slate-100 hover:bg-cyan-100 text-xs font-bold rounded">50L</button>
                        <button type="button" onclick="setPrice(7500000,'₹75 Lakh*')" class="px-2.5 py-1 bg-slate-100 hover:bg-cyan-100 text-xs font-bold rounded">75L</button>
                        <button type="button" onclick="setPrice(10000000,'₹1.00 Cr*')" class="px-2.5 py-1 bg-slate-100 hover:bg-cyan-100 text-xs font-bold rounded">1Cr</button>
                        <button type="button" onclick="setPrice(25000000,'₹2.50 Cr*')" class="px-2.5 py-1 bg-slate-100 hover:bg-cyan-100 text-xs font-bold rounded">2.5Cr</button>
                        <button type="button" onclick="setPrice(50000000,'₹5.00 Cr*')" class="px-2.5 py-1 bg-slate-100 hover:bg-cyan-100 text-xs font-bold rounded">5Cr</button>
                    </div>
                </div>
            </div>

            <div class="grid sm:grid-cols-3 gap-4">
                <div>
                    <label class="block text-sm font-bold text-slate-700 mb-1.5">Unit Size / Area</label>
                    <input type="text" name="area_display" value="{{ old('area_display', $property->area_display) }}" placeholder="450 – 1,800 Sq.Ft."
                           class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-[15px] outline-none">
                </div>
                <div>
                    <label class="block text-sm font-bold text-slate-700 mb-1.5">Card Config Pill</label>
                    <input type="text" name="config_badge" value="{{ old('config_badge', $property->config_badge) }}" placeholder="Retail &amp; Studio / 3 &amp; 4 BHK"
                           class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-[15px] outline-none">
                </div>
                <div>
                    <label class="block text-sm font-bold text-slate-700 mb-1.5">Possession / Status</label>
                    <input type="text" name="possession_status" value="{{ old('possession_status', $property->possession_status ?: 'Under Construction') }}"
                           class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-[15px] outline-none">
                </div>
            </div>

            <div class="grid sm:grid-cols-3 gap-4">
                <div>
                    <label class="block text-sm font-bold text-slate-700 mb-1.5">RERA Number (Optional)</label>
                    <input type="text" name="rera_number" value="{{ old('rera_number', $property->rera_number) }}" placeholder="UPRERAPRJ..."
                           class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-[15px] outline-none">
                </div>
                <div>
                    <label class="block text-sm font-bold text-slate-700 mb-1.5">Sub-Type Heading</label>
                    <input type="text" name="sub_type" value="{{ old('sub_type', $property->sub_type) }}" placeholder="High-Street Retail &amp; Multiplex"
                           class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-[15px] outline-none">
                </div>
                <div>
                    <label class="block text-sm font-bold text-slate-700 mb-1.5">Pincode</label>
                    <input type="text" name="pincode" value="{{ old('pincode', $property->pincode) }}" placeholder="201301"
                           class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-[15px] outline-none">
                </div>
            </div>
        </div>

        <!-- Section 3: Description & Highlights -->
        <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-sm space-y-4">
            <h2 class="rnr-admin-heading font-extrabold text-[#0d1b2a] border-b border-slate-100 pb-2.5">3. Description, Highlights &amp; Amenities</h2>

            <div>
                <label class="block text-base font-bold text-slate-700 mb-1.5">Short Card Summary (1–2 lines)</label>
                <textarea name="short_description" rows="3" class="w-full px-4 py-3 rounded-xl border border-slate-300 text-base leading-relaxed outline-none focus:border-cyan-500" style="font-size: 17px;">{{ old('short_description', $property->short_description) }}</textarea>
            </div>

            <div>
                <label class="block text-base font-bold text-slate-700 mb-1.5">Full Project Description</label>
                <textarea name="description" rows="6" class="w-full px-4 py-3 rounded-xl border border-slate-300 text-base leading-relaxed outline-none focus:border-cyan-500" style="font-size: 17px;">{{ old('description', $property->description) }}</textarea>
            </div>

            <div class="grid sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-[15px] font-bold text-slate-700 mb-1.5">Key Highlights (1 per line)</label>
                    <textarea name="highlights_text" rows="4" placeholder="100% Clear Title&#10;Double-Height Retail Frontage"
                              class="w-full px-4 py-3 rounded-xl border border-slate-300 text-[15.5px] leading-relaxed outline-none focus:border-cyan-500">{{ old('highlights_text', is_array($property->highlights) ? implode("\n", $property->highlights) : '') }}</textarea>
                </div>
                <div>
                    <label class="block text-[15px] font-bold text-slate-700 mb-1.5">Location Distances (1 per line)</label>
                    <textarea name="distances_text" rows="4" placeholder="5 Mins from Expressway&#10;10 Mins from Metro Station"
                              class="w-full px-4 py-3 rounded-xl border border-slate-300 text-[15.5px] leading-relaxed outline-none focus:border-cyan-500">{{ old('distances_text', is_array($property->location_distances) ? implode("\n", $property->location_distances) : '') }}</textarea>
                </div>
            </div>

            <div>
                @php
                    $curAm = old('amenities', $property->amenities ?? []);
                    $curAm = is_array($curAm) ? $curAm : [];
                    $allAmenities = array_values(array_unique(array_merge($amenitiesPreset, $curAm)));
                @endphp
                <div class="flex flex-wrap items-center justify-between gap-2 mb-2.5">
                    <div class="flex items-center gap-2">
                        <label class="text-[15px] font-bold text-slate-700">Tick Amenities</label>
                        <span id="amenitiesSelectedCount" class="text-xs font-bold px-2.5 py-0.5 rounded-full bg-cyan-50 text-cyan-800 border border-cyan-200">
                            0 / {{ count($allAmenities) }}
                        </span>
                    </div>
                    <label class="inline-flex items-center gap-2 px-3 py-1.5 rounded-xl bg-slate-100 hover:bg-cyan-50 border border-slate-200 cursor-pointer text-xs font-bold text-slate-700" style="touch-action: manipulation;">
                        <input type="checkbox" id="selectAllAmenities" class="w-4 h-4 accent-cyan-600">
                        <span>Select All</span>
                    </label>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-2.5 text-[15px]">
                    @foreach($allAmenities as $am)
                    <label class="flex items-center gap-2.5 p-3 rounded-xl bg-slate-50 border border-slate-200 cursor-pointer hover:border-cyan-400">
                        <input type="checkbox" name="amenities[]" value="{{ $am }}" {{ in_array($am, $curAm) ? 'checked' : '' }} class="rnr-amenity-checkbox w-4 h-4 accent-cyan-600">
                        <span class="font-medium text-slate-800">{{ $am }}</span>
                    </label>
                    @endforeach
                </div>
                <input type="text" name="custom_amenities" placeholder="Add extra amenities (comma separated)..."
                       class="mt-3 w-full px-4 py-3 rounded-xl border border-slate-300 text-[15.5px] outline-none focus:border-cyan-500">
            </div>
        </div>
    </div>

    <!-- RIGHT 4 COLS: PUBLISH & IMAGES UPLOAD -->
    <div class="lg:col-span-4 space-y-6">
        <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-sm space-y-4">
            <h3 class="text-base font-extrabold text-[#0d1b2a] border-b border-slate-100 pb-2">Visibility &amp; Display</h3>

            <label class="flex items-center justify-between p-3.5 rounded-xl bg-slate-50 border border-slate-200 text-sm font-bold cursor-pointer">
                <span>Published (Show Live)</span>
                <input type="checkbox" name="is_active" value="1" {{ old('is_active', $property->is_active ?? true) ? 'checked' : '' }} class="w-5 h-5 accent-emerald-600">
            </label>
            <label class="flex items-center justify-between p-3.5 rounded-xl bg-amber-50 border border-amber-200 text-sm font-bold cursor-pointer">
                <span>★ Feature on Homepage</span>
                <input type="checkbox" name="is_featured" value="1" {{ old('is_featured', $property->is_featured) ? 'checked' : '' }} class="w-5 h-5 accent-amber-600">
            </label>
            <label class="flex items-center justify-between p-3.5 rounded-xl bg-slate-50 border border-slate-200 text-sm font-bold cursor-pointer">
                <span>Also Show in Studio Suites</span>
                <input type="checkbox" name="is_studio" value="1" {{ old('is_studio', $property->is_studio) ? 'checked' : '' }} class="w-5 h-5 accent-cyan-600">
            </label>
            <input type="hidden" name="is_rera_verified" value="1">

            <div>
                <label class="block text-sm font-bold text-slate-700 mb-1.5">Display Order (Smaller = First)</label>
                <input type="number" name="sort_order" value="{{ old('sort_order', $property->sort_order ?? 0) }}"
                       class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-[15px] outline-none">
            </div>
        </div>

        <!-- Featured Image -->
        <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-sm space-y-3">
            <h3 class="text-base font-extrabold text-[#0d1b2a] border-b border-slate-100 pb-2">Main Cover Image</h3>
            <img id="coverPreviewImg" src="{{ asset($property->featured_image ?: 'uploads/properties/luxury_highrise_towers.jpg') }}" class="w-full h-44 object-cover rounded-xl border border-slate-200" alt="">
            <div>
                <label class="block text-sm font-bold text-slate-700 mb-1">Upload New Image</label>
                <input type="file" name="featured_image_file" accept="image/*" onchange="previewCoverFile(this)" class="w-full text-sm">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-500 mb-1">Or Choose Clean Default Render</label>
                <select name="featured_image_url" onchange="if(this.value){document.getElementById('coverPreviewImg').src='{{ rtrim(asset('/'), '/') }}/' + this.value}" class="w-full px-3 py-2.5 rounded-xl border border-slate-300 text-sm bg-white outline-none">
                    <option value="">-- Keep / Auto Default --</option>
                    <option value="uploads/properties/luxury_highrise_towers.jpg" {{ ($property->featured_image ?? '') === 'uploads/properties/luxury_highrise_towers.jpg' ? 'selected' : '' }}>Luxury High-Rise Towers</option>
                    <option value="uploads/properties/commercial_highstreet.jpg" {{ ($property->featured_image ?? '') === 'uploads/properties/commercial_highstreet.jpg' ? 'selected' : '' }}>Commercial High-Street Retail</option>
                    <option value="uploads/properties/commercial_mall_glass.jpg" {{ ($property->featured_image ?? '') === 'uploads/properties/commercial_mall_glass.jpg' ? 'selected' : '' }}>Glass Commercial Mall</option>
                    <option value="uploads/properties/grade_a_office_tower.jpg" {{ ($property->featured_image ?? '') === 'uploads/properties/grade_a_office_tower.jpg' ? 'selected' : '' }}>Grade-A IT Office Tower</option>
                    <option value="uploads/properties/luxury_studio_suite.jpg" {{ ($property->featured_image ?? '') === 'uploads/properties/luxury_studio_suite.jpg' ? 'selected' : '' }}>Luxury Studio Suite</option>
                    <option value="uploads/properties/goa_villa_enclave.jpg" {{ ($property->featured_image ?? '') === 'uploads/properties/goa_villa_enclave.jpg' ? 'selected' : '' }}>Luxury Villa Enclave</option>
                    <option value="uploads/properties/luxury-twilight-township.jpg" {{ ($property->featured_image ?? '') === 'uploads/properties/luxury-twilight-township.jpg' ? 'selected' : '' }}>Luxury Twilight Township</option>
                    @if($property->featured_image && !in_array($property->featured_image, ['uploads/properties/luxury_highrise_towers.jpg','uploads/properties/commercial_highstreet.jpg','uploads/properties/commercial_mall_glass.jpg','uploads/properties/grade_a_office_tower.jpg','uploads/properties/luxury_studio_suite.jpg','uploads/properties/goa_villa_enclave.jpg','uploads/properties/luxury-twilight-township.jpg']))
                        <option value="{{ $property->featured_image }}" selected>Current: {{ basename($property->featured_image) }}</option>
                    @endif
                </select>
            </div>
        </div>

        <!-- Multi-Photo Gallery -->
        <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-sm space-y-3">
            <h3 class="text-base font-extrabold text-[#0d1b2a] border-b border-slate-100 pb-2">Gallery Photos</h3>
            @if($property->exists && $property->images->count() > 0)
            <div>
                <div class="text-xs font-bold uppercase tracking-wider text-slate-500 mb-2">Saved Gallery Photos ({{ $property->images->count() }})</div>
                <div class="grid grid-cols-2 gap-2">
                    @foreach($property->images as $img)
                    <div class="relative group rounded-lg overflow-hidden border border-slate-200">
                        <img src="{{ asset($img->image_path) }}" class="w-full h-24 object-cover" alt="">
                        @if(auth()->user()?->hasPermission('can_delete'))
                        <button type="button" onclick="deleteSavedMedia('{{ route('admin.property-images.destroy', $img) }}', 'Remove this gallery photo?')"
                                class="absolute top-1 right-1 bg-rose-600 text-white w-7 h-7 rounded-full text-sm font-bold shadow opacity-95 hover:opacity-100" title="Delete saved photo">&times;</button>
                        @endif
                    </div>
                    @endforeach
                </div>
            </div>
            @endif

            <div id="galleryNewPreviewWrap" class="hidden space-y-2">
                <div class="flex items-center justify-between">
                    <span id="galleryNewCountLabel" class="text-xs font-bold uppercase tracking-wider text-emerald-700">Selected to Upload</span>
                    <button type="button" onclick="galleryPicker.clear()" class="text-xs font-bold text-rose-600 hover:underline">Clear Selected</button>
                </div>
                <div id="galleryNewPreviewGrid" class="grid grid-cols-2 gap-2"></div>
            </div>

            <div>
                <label class="block text-sm font-bold text-slate-700 mb-1">Upload Gallery Images (Multiple)</label>
                <input type="file" id="galleryFilesInput" name="gallery_files[]" multiple accept="image/*" onchange="galleryPicker.addFiles(this)" class="w-full text-sm">
                <p class="text-xs text-slate-400 mt-1">Select one or more photos — previews appear above right away before saving.</p>
            </div>
        </div>

        <!-- Multi-Video Gallery -->
        <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-sm space-y-3">
            <h3 class="text-base font-extrabold text-[#0d1b2a] border-b border-slate-100 pb-2">Property Videos (Multiple)</h3>
            @if($property->exists && $property->videos->count() > 0)
            <div>
                <div class="text-xs font-bold uppercase tracking-wider text-slate-500 mb-2">Saved Videos ({{ $property->videos->count() }})</div>
                <div class="space-y-2.5">
                    @foreach($property->videos as $vid)
                    @php $embedUrl = $vid->video_type === 'youtube' ? $vid->youtubeEmbedUrl() : null; @endphp
                    <div class="relative rounded-xl overflow-hidden border border-slate-200 bg-slate-900">
                        @if($embedUrl)
                            <div class="aspect-video w-full">
                                <iframe src="{{ $embedUrl }}" class="w-full h-full" allowfullscreen loading="lazy"></iframe>
                            </div>
                        @else
                            <video src="{{ $vid->playbackUrl() }}" controls playsinline preload="metadata" class="w-full h-36 object-cover bg-slate-950"></video>
                        @endif
                        <div class="px-2.5 py-1.5 bg-slate-900 text-white text-xs font-medium flex items-center justify-between gap-2">
                            <span class="truncate">{{ $vid->title ?: 'Property Video' }}</span>
                            @if(auth()->user()?->hasPermission('can_delete'))
                            <button type="button" onclick="deleteSavedMedia('{{ route('admin.property-videos.destroy', $vid) }}', 'Remove this property video?')"
                                    class="px-2 py-0.5 rounded bg-rose-600 hover:bg-rose-700 text-white text-[11px] font-bold shrink-0">Delete</button>
                            @endif
                        </div>
                    </div>
                    @endforeach
                </div>
            </div>
            @endif

            <div id="videoNewPreviewWrap" class="hidden space-y-2">
                <div class="flex items-center justify-between">
                    <span id="videoNewCountLabel" class="text-xs font-bold uppercase tracking-wider text-emerald-700">Selected Videos to Upload</span>
                    <button type="button" onclick="videoPicker.clear()" class="text-xs font-bold text-rose-600 hover:underline">Clear Selected</button>
                </div>
                <div id="videoNewPreviewGrid" class="space-y-2"></div>
            </div>

            <div>
                <label class="block text-sm font-bold text-slate-700 mb-1">Upload Property Videos (Multiple)</label>
                <input type="file" id="videoFilesInput" name="video_files[]" multiple accept="video/mp4,video/webm,video/quicktime,video/x-m4v" onchange="videoPicker.addFiles(this)" class="w-full text-sm">
                <p class="text-xs text-slate-400 mt-1">MP4 / WebM / MOV supported (up to 50 MB each). Previews appear above before saving.</p>
            </div>

            <div class="pt-1 border-t border-slate-100">
                <label class="block text-xs font-bold text-slate-600 mb-1">Or Add YouTube / Video URLs (Optional, 1 per line)</label>
                <textarea name="video_urls" rows="2" placeholder="https://www.youtube.com/watch?v=..."
                          class="w-full px-3 py-2 rounded-xl border border-slate-300 text-sm outline-none focus:border-cyan-500">{{ old('video_urls') }}</textarea>
            </div>
        </div>
    </div>

    <!-- BOTTOM SUBMIT BAR -->
    <div class="lg:col-span-12 bg-white rounded-2xl border border-slate-200 p-5 shadow-sm flex flex-col sm:flex-row items-center justify-between gap-4">
        <div class="text-sm text-slate-500">
            Review all property details, cover image, gallery photos, and videos before saving.
        </div>
        <div class="flex flex-wrap items-center gap-3 w-full sm:w-auto justify-end">
            <a href="{{ route('admin.properties.index') }}" class="px-5 py-3 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-sm transition">
                Cancel
            </a>
            <button type="submit" name="save_action" value="stay"
                    class="w-full sm:w-auto px-8 py-3.5 rounded-xl bg-gradient-to-r from-[#09121d] to-[#162a45] hover:from-teal-700 hover:to-cyan-500 text-white font-bold text-base shadow-lg transition">
                {{ $property->exists ? 'Update Property Changes' : 'Save & Publish Property →' }}
            </button>
        </div>
    </div>
</form>

<!-- Hidden standalone form for deleting gallery images safely without nested forms -->
<form id="delGalleryImgForm" method="POST" class="hidden">
    @csrf @method('DELETE')
</form>

<script>
function setPrice(num, disp) {
    document.getElementById('fPriceNum').value = num;
    document.getElementById('fPriceDisp').value = disp;
}
function previewCoverFile(input) {
    if (input.files && input.files[0]) {
        const reader = new FileReader();
        reader.onload = e => document.getElementById('coverPreviewImg').src = e.target.result;
        reader.readAsDataURL(input.files[0]);
    }
}
function createMultiMediaPicker(opts) {
    const dt = new DataTransfer();
    const inputEl = document.getElementById(opts.inputId);
    const wrapEl = document.getElementById(opts.wrapId);
    const gridEl = document.getElementById(opts.gridId);
    const labelEl = document.getElementById(opts.labelId);

    function syncAndRender() {
        inputEl.files = dt.files;
        const files = Array.from(dt.files);
        gridEl.innerHTML = '';
        if (files.length === 0) {
            wrapEl.classList.add('hidden');
            return;
        }
        wrapEl.classList.remove('hidden');
        labelEl.textContent = `${opts.countPrefix} (${files.length})`;

        files.forEach((file, idx) => {
            const card = document.createElement('div');
            card.className = 'relative rounded-lg overflow-hidden border border-emerald-300 bg-slate-50';
            const objUrl = URL.createObjectURL(file);

            if (opts.kind === 'video') {
                const video = document.createElement('video');
                video.className = 'w-full h-28 object-cover bg-slate-950';
                video.controls = true;
                video.muted = true;
                video.playsInline = true;
                video.preload = 'metadata';
                video.src = objUrl;
                card.appendChild(video);
            } else {
                const img = document.createElement('img');
                img.className = 'w-full h-24 object-cover';
                img.alt = file.name;
                img.onload = () => URL.revokeObjectURL(objUrl);
                img.src = objUrl;
                card.appendChild(img);
            }

            const badge = document.createElement('span');
            badge.className = 'absolute top-1 left-1 bg-emerald-600 text-white text-[10px] font-bold px-1.5 py-0.5 rounded shadow';
            badge.textContent = opts.kind === 'video' ? `${(file.size / (1024 * 1024)).toFixed(1)} MB` : 'New';

            const btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'absolute top-1 right-1 bg-rose-600 text-white w-6 h-6 rounded-full text-xs font-bold shadow opacity-95 hover:opacity-100';
            btn.title = 'Remove selected file';
            btn.textContent = '×';
            btn.addEventListener('click', () => {
                const next = new DataTransfer();
                Array.from(dt.files).forEach((f, i) => { if (i !== idx) next.items.add(f); });
                dt.items.clear();
                Array.from(next.files).forEach(f => dt.items.add(f));
                syncAndRender();
            });

            const caption = document.createElement('div');
            caption.className = 'text-[11px] font-medium text-white bg-slate-900/75 px-1.5 py-0.5 truncate';
            caption.title = file.name;
            caption.textContent = file.name;

            card.appendChild(badge);
            card.appendChild(btn);
            card.appendChild(caption);
            gridEl.appendChild(card);
        });
    }

    return {
        addFiles(input) {
            Array.from(input.files || []).forEach(file => {
                const exists = Array.from(dt.files).some(
                    f => f.name === file.name && f.size === file.size && f.lastModified === file.lastModified
                );
                if (!exists) dt.items.add(file);
            });
            syncAndRender();
        },
        clear() {
            dt.items.clear();
            syncAndRender();
        }
    };
}
const galleryPicker = createMultiMediaPicker({
    kind: 'image',
    inputId: 'galleryFilesInput',
    wrapId: 'galleryNewPreviewWrap',
    gridId: 'galleryNewPreviewGrid',
    labelId: 'galleryNewCountLabel',
    countPrefix: 'Selected to Upload'
});
const videoPicker = createMultiMediaPicker({
    kind: 'video',
    inputId: 'videoFilesInput',
    wrapId: 'videoNewPreviewWrap',
    gridId: 'videoNewPreviewGrid',
    labelId: 'videoNewCountLabel',
    countPrefix: 'Selected Videos to Upload'
});
function deleteSavedMedia(actionUrl, confirmMsg) {
    if (!confirm(confirmMsg)) return;
    const f = document.getElementById('delGalleryImgForm');
    f.action = actionUrl;
    f.submit();
}

(function () {
    const master = document.getElementById('selectAllAmenities');
    const countBadge = document.getElementById('amenitiesSelectedCount');
    const boxes = Array.from(document.querySelectorAll('.rnr-amenity-checkbox'));
    if (!master || !boxes.length) return;

    function syncAmenitiesState() {
        const checkedCount = boxes.filter(b => b.checked).length;
        master.checked = checkedCount === boxes.length;
        master.indeterminate = checkedCount > 0 && checkedCount < boxes.length;
        if (countBadge) {
            countBadge.textContent = `${checkedCount} / ${boxes.length}`;
        }
    }

    master.addEventListener('change', function () {
        boxes.forEach(b => { b.checked = master.checked; });
        syncAmenitiesState();
    });

    boxes.forEach(b => b.addEventListener('change', syncAmenitiesState));
    syncAmenitiesState();
})();
</script>
@endsection
