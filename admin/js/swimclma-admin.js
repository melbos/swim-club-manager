/* Swim Club Manager — Admin JS */
( function () {
    'use strict';

    document.addEventListener( 'DOMContentLoaded', function () {

        // Delete confirmation links.
        document.querySelectorAll( '.sc-delete-confirm' ).forEach( function ( link ) {
            link.addEventListener( 'click', function ( e ) {
                if ( ! window.confirm( this.dataset.confirm || 'Are you sure?' ) ) {
                    e.preventDefault();
                }
            } );
        } );

        // Attendance: P/A/E toggle buttons — keep active class in sync with radio state.
        document.querySelectorAll( '.sc-att-btns' ).forEach( function ( group ) {
            group.querySelectorAll( '.sc-att-btn' ).forEach( function ( btn ) {
                var radio = btn.querySelector( 'input[type="radio"]' );
                if ( ! radio ) { return; }
                radio.addEventListener( 'change', function () {
                    group.querySelectorAll( '.sc-att-btn' ).forEach( function ( b ) {
                        b.classList.remove( 'is-active' );
                    } );
                    btn.classList.add( 'is-active' );
                } );
            } );
        } );

        // Attendance: "All present / All absent" bulk buttons.
        document.querySelectorAll( '.sc-att-mark-all' ).forEach( function ( btn ) {
            btn.addEventListener( 'click', function () {
                var status = this.dataset.status;
                document.querySelectorAll( '.sc-att-btns' ).forEach( function ( group ) {
                    group.querySelectorAll( '.sc-att-btn' ).forEach( function ( b ) {
                        b.classList.remove( 'is-active' );
                        var radio = b.querySelector( 'input[type="radio"]' );
                        if ( radio && radio.value === status ) {
                            radio.checked = true;
                            b.classList.add( 'is-active' );
                        }
                    } );
                } );
            } );
        } );

        // Generic photo preview on file select — used by both the Member and
        // Club Equipment forms (never both present on the same page).
        var scPhotoInput = document.getElementById( 'swimclma_photo' );
        var scPhotoPreview = document.getElementById( 'sc-photo-preview' );
        if ( scPhotoInput && scPhotoPreview ) {
            scPhotoInput.addEventListener( 'change', function () {
                var file = this.files[ 0 ];
                if ( ! file ) { return; }
                var reader = new FileReader();
                reader.onload = function ( e ) {
                    scPhotoPreview.innerHTML = '<img src="' + e.target.result
                        + '" alt="" style="width:96px;height:96px;object-fit:cover;border-radius:6px;display:block;">';
                };
                reader.readAsDataURL( file );
            } );
        }

        labelTableCells();
        initGroupsScheduleForm();
        initMemberForm();
        initMemberCompetitionSection();
        initEquipmentForm();

    } );

    // ── Lists on a phone ─────────────────────────────────────────────────────
    // Each row becomes a card there (see swimclma-admin-mobile.css), and every
    // value needs the name of its column, which is copied from the header.
    function labelTableCells() {
        document.querySelectorAll( '.swimclma-admin table.wp-list-table:not(.sc-mr-table):not(.sc-att-table)' ).forEach( function ( table ) {
            var labels = Array.prototype.map.call( table.querySelectorAll( 'thead tr:last-child > *' ), function ( th ) {
                return th.textContent.trim().replace( /\s+/g, ' ' );
            } );
            table.querySelectorAll( 'tbody tr' ).forEach( function ( row ) {
                if ( row.children.length !== labels.length ) { return; }
                Array.prototype.forEach.call( row.children, function ( cell, i ) {
                    cell.dataset.label = labels[ i ];
                    var text = cell.textContent.trim();
                    if ( ( text === '' || text === '—' ) && ! cell.querySelector( 'img, input, select, button, svg, .dashicons' ) ) {
                        cell.classList.add( 'sc-cell-empty' );
                    }
                } );
            } );
            table.classList.add( 'sc-cards' );
        } );
    }

    // ── Groups & Schedules form ──────────────────────────────────────────────
    function initGroupsScheduleForm() {
        function calcDuration( startEl, endEl, labelEl ) {
            if ( ! startEl || ! endEl || ! labelEl || ! startEl.value || ! endEl.value ) {
                if ( labelEl ) { labelEl.textContent = ''; }
                return;
            }
            var s    = startEl.value.split( ':' ).map( Number );
            var e    = endEl.value.split( ':' ).map( Number );
            var mins = ( e[ 0 ] * 60 + e[ 1 ] ) - ( s[ 0 ] * 60 + s[ 1 ] );
            if ( mins <= 0 ) { labelEl.textContent = ''; return; }
            var h = Math.floor( mins / 60 ), m = mins % 60;
            labelEl.textContent = h ? h + 'h ' + ( m ? m + 'min' : '' ) : m + 'min';
        }

        var wdStart = document.getElementById( 'swimclma_time_start' );
        var wdEnd   = document.getElementById( 'swimclma_time_end' );
        var wdDur   = document.getElementById( 'sc-duration' );
        if ( wdStart && wdEnd ) {
            wdStart.addEventListener( 'change', function () { calcDuration( wdStart, wdEnd, wdDur ); } );
            wdEnd.addEventListener( 'change',   function () { calcDuration( wdStart, wdEnd, wdDur ); } );
            calcDuration( wdStart, wdEnd, wdDur );
        }

        var satStart = document.getElementById( 'swimclma_time_sat_start' );
        var satEnd   = document.getElementById( 'swimclma_time_sat_end' );
        var satDur   = document.getElementById( 'sc-sat-duration' );
        if ( satStart && satEnd ) {
            satStart.addEventListener( 'change', function () { calcDuration( satStart, satEnd, satDur ); } );
            satEnd.addEventListener( 'change',   function () { calcDuration( satStart, satEnd, satDur ); } );
            calcDuration( satStart, satEnd, satDur );
        }

        var amCheckbox = document.getElementById( 'swimclma_has_morning' );
        var amRows     = document.querySelectorAll( '.sc-am-section' );
        var amStart    = document.getElementById( 'swimclma_time_am_start' );
        var amEnd      = document.getElementById( 'swimclma_time_am_end' );
        var amDur      = document.getElementById( 'sc-am-duration' );
        var amPmStart  = document.getElementById( 'swimclma_time_am_pm_start' );
        var amPmEnd    = document.getElementById( 'swimclma_time_am_pm_end' );
        var amPmDur    = document.getElementById( 'sc-am-pm-duration' );

        if ( amStart && amEnd ) {
            amStart.addEventListener( 'change', function () { calcDuration( amStart, amEnd, amDur ); } );
            amEnd.addEventListener( 'change',   function () { calcDuration( amStart, amEnd, amDur ); } );
            calcDuration( amStart, amEnd, amDur );
        }
        if ( amPmStart && amPmEnd ) {
            amPmStart.addEventListener( 'change', function () { calcDuration( amPmStart, amPmEnd, amPmDur ); } );
            amPmEnd.addEventListener( 'change',   function () { calcDuration( amPmStart, amPmEnd, amPmDur ); } );
            calcDuration( amPmStart, amPmEnd, amPmDur );
        }
        if ( amCheckbox ) {
            amCheckbox.addEventListener( 'change', function () {
                var show = amCheckbox.checked;
                amRows.forEach( function ( r ) { r.style.display = show ? '' : 'none'; } );
                if ( ! show ) {
                    [ amStart, amEnd, amPmStart, amPmEnd ].forEach( function ( el ) { if ( el ) { el.value = ''; } } );
                    [ amDur, amPmDur ].forEach( function ( el ) { if ( el ) { el.textContent = ''; } } );
                    document.querySelectorAll( 'input[name="_swimclma_days_am[]"]' ).forEach( function ( cb ) { cb.checked = false; } );
                }
            } );
        }

        document.querySelectorAll( 'input[name="_swimclma_days_am[]"]' ).forEach( function ( cb ) {
            cb.addEventListener( 'change', function () {
                cb.closest( 'label' ).classList.toggle( 'sc-day-am-label--active', cb.checked );
            } );
        } );

        var satCheckbox = document.querySelector( 'input[name="_swimclma_days[]"][value="sat"]' );
        var satRow      = document.getElementById( 'sc-sat-time-row' );
        var wdLabel     = document.getElementById( 'sc-time-label' );

        function toggleSatRow() {
            if ( ! satRow || ! satCheckbox ) { return; }
            var checked = satCheckbox.checked;
            satRow.style.display = checked ? '' : 'none';
            if ( wdLabel && window.swimclmaData ) {
                wdLabel.textContent = checked ? swimclmaData.i18n.weekdayTime : swimclmaData.i18n.time;
            }
            if ( ! checked && satStart && satEnd ) {
                satStart.value = '';
                satEnd.value   = '';
                if ( satDur ) { satDur.textContent = ''; }
            }
        }

        if ( satCheckbox ) {
            satCheckbox.addEventListener( 'change', toggleSatRow );
        }
    }

    // ── Member form ───────────────────────────────────────────────────────────
    function initMemberForm() {
        var cb  = document.getElementById( 'swimclma_is_contestant' );
        var row = document.getElementById( 'sc-pristupnica-row' );
        if ( cb && row ) {
            cb.addEventListener( 'change', function () {
                row.style.display = this.checked ? '' : 'none';
            } );
        }

        var dobInput = document.getElementById( 'swimclma_dob' );
        var ageSpan  = document.getElementById( 'sc-age-display' );
        function updateAge() {
            if ( ! dobInput || ! dobInput.value || ! ageSpan || ! window.swimclmaData ) { return; }
            var dob  = new Date( dobInput.value );
            var now  = new Date();
            var age  = now.getFullYear() - dob.getFullYear();
            var diff = now.getMonth() - dob.getMonth();
            if ( diff < 0 || ( diff === 0 && now.getDate() < dob.getDate() ) ) { age--; }
            ageSpan.textContent = age >= 0 ? '(' + age + ' ' + swimclmaData.i18n.yearsOld + ')' : '';
        }
        if ( dobInput ) {
            dobInput.addEventListener( 'change', updateAge );
            updateAge();
        }

        var tabs   = document.querySelectorAll( '.sc-member-tabs [data-sc-tab]' );
        var panels = document.querySelectorAll( '[data-sc-tab-panel]' );
        tabs.forEach( function ( tab ) {
            tab.addEventListener( 'click', function ( e ) {
                e.preventDefault();
                var target = this.getAttribute( 'data-sc-tab' );

                tabs.forEach( function ( t ) {
                    t.classList.toggle( 'nav-tab-active', t === tab );
                } );
                panels.forEach( function ( p ) {
                    var slugs = p.getAttribute( 'data-sc-tab-panel' ).split( ' ' );
                    p.style.display = slugs.indexOf( target ) !== -1 ? '' : 'none';
                } );

                if ( window.history && window.history.replaceState ) {
                    var url = new URL( window.location.href );
                    url.searchParams.set( 'tab', target );
                    window.history.replaceState( null, '', url );
                }
            } );
        } );
    }

    // ── Member competition entry section ─────────────────────────────────────
    function initMemberCompetitionSection() {
        if ( ! window.scCompetitionData ) { return; }

        var fees        = scCompetitionData.fees || {};
        var poolLengths = scCompetitionData.poolLengths || {};
        var sel         = document.getElementById( 'swimclma_entry_competition' );
        var feeIn       = document.getElementById( 'swimclma_entry_fee' );
        if ( sel && feeIn ) {
            sel.addEventListener( 'change', function () {
                var fee = fees[ this.value ];
                feeIn.value = ( fee !== undefined && fee !== null ) ? fee : '';

                var poolLength = poolLengths[ this.value ] || '';
                document.querySelectorAll( 'input[name="pool_length"]' ).forEach( function ( radio ) {
                    radio.checked = ( radio.value === poolLength );
                } );
            } );
        }

        // Populate the form from an existing entry when "Edit" is clicked.
        var form = document.getElementById( 'sc-entry-form' );
        document.querySelectorAll( '.sc-entry-edit' ).forEach( function ( link ) {
            link.addEventListener( 'click', function ( e ) {
                e.preventDefault();
                var data = JSON.parse( this.getAttribute( 'data-entry' ) );

                form.querySelector( '#swimclma_entry_competition' ).value  = data.competition_id;
                form.querySelector( '#swimclma_entry_consent' ).checked    = !! data.consent;
                form.querySelector( '#swimclma_entry_consent_date' ).value = data.consent_date || '';
                form.querySelector( '#swimclma_entry_fee' ).value          = data.fee_amount || '';
                form.querySelector( '#swimclma_entry_payment_date' ).value = data.payment_date || '';
                form.querySelector( '#swimclma_entry_notes' ).value        = data.notes || '';

                form.querySelectorAll( 'input[name="fee_status"]' ).forEach( function ( radio ) {
                    radio.checked = ( radio.value === data.fee_status );
                } );
                form.querySelectorAll( 'input[name="pool_length"]' ).forEach( function ( radio ) {
                    radio.checked = ( radio.value === data.pool_length );
                } );

                var disciplines = data.disciplines || [];
                var results     = data.results || {};
                form.querySelectorAll( 'input[name="disciplines[]"]' ).forEach( function ( cb ) {
                    cb.checked = disciplines.indexOf( cb.value ) !== -1;
                } );
                form.querySelectorAll( 'input[name^="result_time"]' ).forEach( function ( input ) {
                    var slug = input.name.slice( 'result_time['.length, -1 );
                    var r = results[ slug ];
                    input.value = ( r && typeof r === 'object' ) ? ( r.time || '' ) : ( r || '' );
                } );
                form.querySelectorAll( 'select[name^="relay_leg"]' ).forEach( function ( sel2 ) {
                    var slug = sel2.name.slice( 'relay_leg['.length, -1 );
                    var r = results[ slug ];
                    sel2.value = ( r && typeof r === 'object' ) ? ( r.leg || '' ) : '';
                } );
                form.querySelectorAll( 'select[name^="relay_stroke"]' ).forEach( function ( sel2 ) {
                    var slug = sel2.name.slice( 'relay_stroke['.length, -1 );
                    var r = results[ slug ];
                    sel2.value = ( r && typeof r === 'object' ) ? ( r.stroke || '' ) : '';
                } );

                form.scrollIntoView( { behavior: 'smooth', block: 'start' } );
            } );
        } );
    }

    // ── Club Equipment form ──────────────────────────────────────────────────
    function initEquipmentForm() {
        var sizeListsEl = document.getElementById( 'sc-stock-by-size' );
        if ( ! sizeListsEl || ! window.swimclmaData || ! swimclmaData.equipmentSizes ) { return; }

        var sizeLists     = swimclmaData.equipmentSizes;
        var stockWrap     = document.getElementById( 'sc-stock-by-size' );
        var stockRows     = document.getElementById( 'sc-stock-rows' );
        var totalsDisplay = document.getElementById( 'sc-stock-totals-display' );
        var singleRows    = document.querySelectorAll( '.sc-stock-single-row' );
        var totalsRow     = document.querySelector( '.sc-stock-totals-row' );
        var typeRadios    = document.querySelectorAll( '.sc-size-type-radio' );
        var yearsSuffix   = ' ' + swimclmaData.i18n.years;

        function recomputeTotals() {
            if ( ! totalsDisplay ) { return; }
            var qty = 0;
            stockRows.querySelectorAll( 'tr' ).forEach( function ( tr ) {
                var q = tr.querySelector( 'input[name$="[qty]"]' );
                qty += q ? ( parseInt( q.value, 10 ) || 0 ) : 0;
            } );
            totalsDisplay.textContent = qty + ' ' + swimclmaData.i18n.total;
        }

        function buildStockRows( type ) {
            stockRows.innerHTML = '';
            var list = sizeLists[ type ] || {};
            Object.keys( list ).forEach( function ( slug ) {
                var label = list[ slug ] + ( type === 'kids' ? yearsSuffix : '' );
                var tr = document.createElement( 'tr' );
                tr.innerHTML = '<td>' + label + '</td>'
                    + '<td><input type="number" min="0" step="1" class="small-text" name="_swimclma_size_stock[' + slug + '][qty]" value="0"></td>';
                stockRows.appendChild( tr );
            } );
            stockRows.addEventListener( 'input', recomputeTotals );
            recomputeTotals();
        }

        typeRadios.forEach( function ( radio ) {
            radio.addEventListener( 'change', function () {
                if ( ! this.checked ) { return; }
                var hasSizing = this.value !== '';
                stockWrap.style.display = hasSizing ? '' : 'none';
                if ( totalsRow ) { totalsRow.style.display = hasSizing ? '' : 'none'; }
                singleRows.forEach( function ( row ) { row.style.display = hasSizing ? 'none' : ''; } );
                if ( hasSizing ) {
                    buildStockRows( this.value );
                } else {
                    stockRows.innerHTML = '';
                }
            } );
        } );

        if ( stockRows ) {
            stockRows.addEventListener( 'input', recomputeTotals );
        }
    }
}() );