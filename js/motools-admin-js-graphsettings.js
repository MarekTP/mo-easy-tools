document.addEventListener( 'DOMContentLoaded', function () {
    var svgToggle    = document.getElementById( 'images-enable-svg' );
    var svgGroup     = document.getElementById( 'svgsettingsgroup' );

    function toggleSvgGroup() {
        if ( ! svgGroup ) return;
        var inputs = svgGroup.querySelectorAll( 'input' );
        inputs.forEach( function ( el ) {
            if ( svgToggle && svgToggle.checked ) {
                el.removeAttribute( 'disabled' );
            } else {
                el.setAttribute( 'disabled', 'disabled' );
            }
        } );
    }

    if ( svgToggle ) {
        svgToggle.addEventListener( 'change', toggleSvgGroup );
        toggleSvgGroup();
    }
} );
