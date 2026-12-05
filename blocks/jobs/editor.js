( function ( wp ) {
	var el = wp.element.createElement;
	var __ = wp.i18n.__;
	var C = wp.components;

	wp.blocks.registerBlockType( 'twdatatools-job-listings/jobs', {
		edit: function ( props ) {
			var a = props.attributes;
			var set = props.setAttributes;
			var blockProps = wp.blockEditor.useBlockProps();

			function text( label, key, help ) {
				return el( C.TextControl, {
					label: label,
					help: help,
					value: a[ key ],
					onChange: function ( v ) {
						var o = {};
						o[ key ] = v;
						set( o );
					},
				} );
			}

			return el(
				'div',
				blockProps,
				el(
					wp.blockEditor.InspectorControls,
					null,
					el(
						C.PanelBody,
						{ title: __( 'Job filter', 'twdatatools-job-listings' ), initialOpen: true },
						text( __( 'Company slug', 'twdatatools-job-listings' ), 'company', __( 'For example: aecom. Use one of company, role or location.', 'twdatatools-job-listings' ) ),
						text( __( 'Role slug', 'twdatatools-job-listings' ), 'role' ),
						text( __( 'Location slug', 'twdatatools-job-listings' ), 'location' ),
						el( C.ToggleControl, {
							label: __( 'Remote only', 'twdatatools-job-listings' ),
							checked: !! a.remote,
							onChange: function ( v ) {
								set( { remote: v } );
							},
						} )
					),
					el(
						C.PanelBody,
						{ title: __( 'Display', 'twdatatools-job-listings' ), initialOpen: false },
						el( C.RangeControl, {
							label: __( 'Max jobs (0 = use default)', 'twdatatools-job-listings' ),
							value: a.limit,
							min: 0,
							max: 100,
							onChange: function ( v ) {
								set( { limit: v || 0 } );
							},
						} ),
						el( C.RangeControl, {
							label: __( 'Columns', 'twdatatools-job-listings' ),
							value: a.columns,
							min: 1,
							max: 3,
							onChange: function ( v ) {
								set( { columns: v || 1 } );
							},
						} ),
						el( C.ToggleControl, {
							label: __( 'Show posted date', 'twdatatools-job-listings' ),
							checked: !! a.show_date,
							onChange: function ( v ) {
								set( { show_date: v } );
							},
						} )
					)
				),
				el( wp.serverSideRender, {
					block: 'twdatatools-job-listings/jobs',
					attributes: a,
				} )
			);
		},
		save: function () {
			return null;
		},
	} );
} )( window.wp );
