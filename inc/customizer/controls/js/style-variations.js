/**
 * Apply a style variation to the settings it covers.
 *
 * Choosing a style fills in the global colors, button colors and fonts, so each
 * one stays visible and editable in its own section.
 */
( function( api, data ) {
	'use strict';

	var settingId = function( name ) {
		return 'webpress_settings[' + name + ']';
	};

	api.bind( 'ready', function() {
		var style = api( settingId( 'style_variation' ) );
		var colors = api( settingId( 'global_colors' ) );
		var fonts = api( settingId( 'font_pairing' ) );
		var buttonNames = Object.keys( data.defaultButtons );
		var saved;

		if ( ! style || ! colors || ! fonts ) {
			return;
		}

		// PHP arrays can arrive as objects.
		function toList( value ) {
			return Object.keys( value || {} ).map( function( key ) {
				return value[ key ];
			} );
		}

		function takeSnapshot() {
			var buttons = {};

			buttonNames.forEach( function( name ) {
				buttons[ name ] = api( settingId( name ) ).get();
			} );

			saved = {
				style: style.get(),
				colors: colors.get(),
				fonts: fonts.get(),
				buttons: buttons,
			};
		}

		// Recolor the palette and keep any colors the user added.
		function mergePalette( palette ) {
			var list = toList( colors.get() ).map( function( item ) {
				return palette[ item.slug ] ? Object.assign( {}, item, { color: palette[ item.slug ] } ) : item;
			} );

			var slugs = list.map( function( item ) {
				return item.slug;
			} );

			Object.keys( palette ).forEach( function( slug ) {
				if ( -1 === slugs.indexOf( slug ) ) {
					list.push( { name: slug, slug: slug, color: palette[ slug ] } );
				}
			} );

			return list;
		}

		// The color controls keep their own copy of the value, so draw them again.
		function redraw( id ) {
			var control = api.control( id );

			if ( control && control.renderContent && 'resolved' === control.deferred.embedded.state() ) {
				control.renderContent();
			}
		}

		function apply( slug ) {
			var variation = data.variations[ slug ];
			var next;

			if ( slug === saved.style ) {
				// Going back to the saved style brings back the saved colors and fonts.
				next = saved;
			} else {
				next = {
					colors: mergePalette( variation ? variation.palette : data.defaultPalette ),
					fonts: variation ? variation.fonts : '',
					buttons: variation ? variation.buttons : data.defaultButtons,
				};
			}

			colors.set( next.colors );
			fonts.set( next.fonts );
			redraw( colors.id );

			buttonNames.forEach( function( name ) {
				api( settingId( name ) ).set( next.buttons[ name ] );
				redraw( settingId( name ) );
			} );
		}

		takeSnapshot();
		style.bind( apply );
		api.bind( 'saved', takeSnapshot );
	} );
}( wp.customize, window.webpressStyleVariations ) );
