document.addEventListener( 'DOMContentLoaded', function () {
    var hideAllToggle = document.getElementById( 'hideallinfo' );

    function checkHideInfo() {
        var group  = document.getElementById( 'hideinfogroup' );
        var rssGrp = document.getElementById( 'hiderssgroup' );
        if ( ! group ) return;

        var inputs = group.querySelectorAll( 'input[type="checkbox"]' );
        // Když je "hide all" zaškrtnuto, individuální volby jsou zbytečné — disabled
        // Když není, uživatel může vybírat → enabled
        inputs.forEach( function ( el ) {
            if ( hideAllToggle && hideAllToggle.checked ) {
                el.setAttribute( 'disabled', 'disabled' );
            } else {
                el.removeAttribute( 'disabled' );
            }
        } );
    }

    if ( hideAllToggle ) {
        hideAllToggle.addEventListener( 'change', checkHideInfo );
        checkHideInfo();
    }
} );
