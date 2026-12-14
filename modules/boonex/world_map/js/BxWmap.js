function BxWmap (oMap, sGetDataUrl, sInstanceName, sElementId, sMapType) {
    this._oMap = oMap;
    this._sInstanceName = sInstanceName;
    this._sGetDataUrl = sGetDataUrl;
    this._sSaveDataUrl = false;
    this._sSaveLocationUrl = false;
    this._sGetAddressUrl = false;
    this._sShadowUrl = false;
    this._sElementId = sElementId;
    this._sParts = '';
    this._sCustom = '';
    this._sMapType = sMapType ? sMapType : 'normal';
    this._oMarkers = new Object();
    this._aOverlays = [];
    this._oTileLayer = false;
    this._oClickHandler = false;
    this._oZoomHandler = false;
    this._tt = '' + new Date();

    this.setMapType(this._sMapType);
}

/**
 * Set the tile layer. OpenStreetMap needs no key.
 */
BxWmap.prototype.setMapType = function (sMapType) {

    this._sMapType = sMapType;

    var sUrl = 'https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png';
    var sAttrib = '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors';
    var iMaxZoom = 19;

    switch (sMapType) {
        case 'satellite':
        case 'hybrid':
            sUrl = 'https://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}';
            sAttrib = 'Imagery &copy; Esri';
            break;
        case 'terrain':
            sUrl = 'https://{s}.tile.opentopomap.org/{z}/{x}/{y}.png';
            sAttrib = 'Map data &copy; OpenStreetMap contributors, SRTM | Map style &copy; OpenTopoMap (CC-BY-SA)';
            iMaxZoom = 17;
            break;
    }

    if (this._oTileLayer)
        this._oMap.removeLayer(this._oTileLayer);

    this._oTileLayer = L.tileLayer(sUrl, {maxZoom: iMaxZoom, attribution: sAttrib});
    this._oTileLayer.addTo(this._oMap);
}

BxWmap.prototype.updateLocations = function () {

    this.onStartLoadMap ();    

    var $this = this;
    var zoom = this._oMap.getZoom();
    var center = this._oMap.getCenter();
	var bounds = this._oMap.getBounds();
	var southWest = bounds.getSouthWest();
	var northEast = bounds.getNorthEast();    

    var sUrl = this._sGetDataUrl;
    sUrl = sUrl.replace('{zoom}', zoom);
    sUrl = sUrl.replace('{instance}', this._sInstanceName);
    sUrl = sUrl.replace('{lat_min}', southWest.lat);
    sUrl = sUrl.replace('{lat_max}', northEast.lat);
    sUrl = sUrl.replace('{lng_min}', southWest.lng);
    sUrl = sUrl.replace('{lng_max}', northEast.lng);
    sUrl = sUrl.replace('{lat_center}', center.lat);
    sUrl = sUrl.replace('{lng_center}', center.lng);
    sUrl = sUrl.replace('{parts}', this._sParts);
    sUrl = sUrl.replace('{custom}', this._sCustom);
    sUrl = sUrl.replace('{ts}', (new Date()).getTime());

    this.loading(1);
	$.getJSON(sUrl, function(data) {        

        $this._oMarkers = null;
        $this._oMarkers = new Object();
        $this.clearOverlays();

        var l = ('object' == typeof data && null != data) ? data.length : 0;

        for (var i=0 ; i < l ; ++i ) {

            var o = data[i];

            var fLat = parseFloat(o.lat);
            var fLng = parseFloat(o.lng);

            var point = L.latLng(fLat, fLng);
            var marker = $this.createMarker(point, o.data, o.icon.url, {w:o.icon.w, h:o.icon.h});

            var aNames = ('undefined' != typeof o.titles) ? o.titles : o.usernames;
            if (aNames === undefined)
                continue;
            var ll = aNames.length;
            for (var ii=0 ; ii < ll ; ++ii )                 
                $this._oMarkers[aNames[ii]] = marker;

         }

        $this.onLoadMap ();
        $this.loading(0);
	});
}


BxWmap.prototype.loading = function (b) {

    if (!this._sElementId) 
        return;

    bx_map_loading (this._sElementId, b);
}

BxWmap.prototype.createMarker = function (point, html, image, options) {  
    var marker;
    var oOptions = {};

    if (image) {
        oOptions.icon = L.icon({
            iconUrl: image,
            iconSize: [options.w, options.h],
            iconAnchor: [options.w / 2, options.h / 2]
        });
    }

    marker = L.marker(point, oOptions);

	if (html && html.length)
        marker.bindPopup(html, {maxWidth: 300});

    marker.addTo(this._oMap);

    this.addOverlay(marker);

    return marker;
}

BxWmap.prototype.magnify = function (fLat, fLng, iZoom) {
    this._oMap.setView([fLat, fLng], iZoom);
}

BxWmap.prototype.setShadowUrl = function (sUrl) {
    this._sShadowUrl = sUrl;
}

BxWmap.prototype.setGetAddressUrl = function (sUrl) {
    this._sGetAddressUrl = sUrl;
}

BxWmap.prototype.setSaveLocationUrl = function (sUrl) {
    this._sSaveLocationUrl = sUrl;
}

BxWmap.prototype.setSaveDataUrl = function (sUrl) {

    this._sSaveDataUrl = sUrl;

    if (this._oClickHandler) {
        this._oMap.off('click', this._oClickHandler);
        this._oClickHandler = false;
    }
    if (this._oZoomHandler) {
        this._oMap.off('zoomend', this._oZoomHandler);
        this._oZoomHandler = false;
    }

    if (false == sUrl || '' == sUrl)
        return;

    var $this = this;

    this._oClickHandler = function (ev) {
        if ('undefined' == typeof(ev.latlng))
            return;
        $this.saveData (ev.latlng.lat, ev.latlng.lng, 'null', 'null');
        $this.clearOverlays();
        $this.createMarker(ev.latlng);
    };

    this._oZoomHandler = function () {
        $this.saveData ('null', 'null', $this._oMap.getZoom(), $this._sMapType);
    };

    this._oMap.on('click', this._oClickHandler);
    this._oMap.on('zoomend', this._oZoomHandler);
}

BxWmap.prototype.saveData = function (fLat, fLng, iZoom, sMapType) { 

    var $this = this;
    var sUrl = this._sSaveDataUrl;
    sUrl = sUrl.replace('{zoom}', iZoom);
    sUrl = sUrl.replace('{map_type}', sMapType);
    sUrl = sUrl.replace('{lat}', fLat);
    sUrl = sUrl.replace('{lng}', fLng);
    sUrl = sUrl.replace('{instance}', this._sInstanceName);
    sUrl = sUrl.replace('{parts}', this._sParts);
    sUrl = sUrl.replace('{ts}', (new Date()).getTime());

    if ('null' == fLat || 'null' == fLng) {

        sUrl = sUrl.replace('{address}', 'null');
        sUrl = sUrl.replace('{country}', 'null');
        this.loading(1);
        $.get(sUrl, function(responseText) {
            $this.loading(0);
        });

        return;
    }

    var sAddress = 'null';
    var sCountry = 'null';

    var fSave = function () {
        sUrl = sUrl.replace('{address}', sAddress);
        sUrl = sUrl.replace('{country}', sCountry);
        $.get(sUrl, function(responseText) {
            $this.onUpdateAddress ('null' != sAddress ? decodeURIComponent(sAddress) : '');
            $this.loading(0);
        });
    };

    this.loading(1);

    // Get the address of the clicked point from our own server,
    // which uses the free OpenStreetMap geocoder.
    $.getJSON(this._sGetAddressUrl + '/' + fLat + '/' + fLng, function (o) {
        if (o && o.address && o.address.length) {
            sAddress = encodeURIComponent(o.address);
            if (o.country && o.country.length)
                sCountry = encodeURIComponent(o.country);
        }
        fSave();
    }).fail(function () {
        fSave();
    });
}

BxWmap.prototype.saveLocation = function () {

    if (!this._sSaveLocationUrl || '' == this._sSaveLocationUrl)
        return false;

    var oCenter = this._oMap.getCenter();
    var sUrl = this._sSaveLocationUrl;

    sUrl = sUrl.replace('{zoom}', this._oMap.getZoom());
    sUrl = sUrl.replace('{map_type}', this._sMapType);
    sUrl = sUrl.replace('{lat}', oCenter.lat);
    sUrl = sUrl.replace('{lng}', oCenter.lng);
    sUrl = sUrl.replace('{instance}', this._sInstanceName);
    sUrl = sUrl.replace('{parts}', this._sParts);
    sUrl = sUrl.replace('{ts}', (new Date()).getTime());

    this.loading(1);
    var $this = this;    
        $.get(sUrl, function(responseText) {
            $this.loading(0);
            if ('ok' == responseText)
                alert ('Location has been saved');
            else
                alert ('Location saving failed');
        });
    return false;
}

BxWmap.prototype.onStartLoadMap = function () {
    this._isMapLoaded = 0;
    if (window.glBxWmapLocationsMapOnStartLoadCallback === undefined) 
        return;
    glBxWmapLocationsMapOnStartLoadCallback(this);
}

BxWmap.prototype.onLoadMap = function () {
    this._isMapLoaded = 1;
    if (window.glBxWmapLocationsMapOnLoadCallback === undefined) 
        return;
    glBxWmapLocationsMapOnLoadCallback(this);
}

BxWmap.prototype.onUpdateAddress = function (sAddress, sCountry) {
    $('#bx_map_curr_loc').html (sAddress); 
}

BxWmap.prototype.setParts = function (s) {
    this._sParts = s;
}

BxWmap.prototype.setCustom = function (s) {
    this._sCustom = s;
}

BxWmap.prototype.addOverlay = function (o) {
    this._aOverlays[this._aOverlays.length] = o;
}

BxWmap.prototype.clearOverlays = function () {
    while(this._aOverlays[0])
        this._oMap.removeLayer(this._aOverlays.pop());
}

function bx_map_loading (sId, b) {
    bx_loading(sId, b);
}
