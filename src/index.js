import { Button, Spinner, Notice, Panel, PanelBody } from '@wordpress/components';
import { useState, render, createRoot } from '@wordpress/element';
import apiFetch from '@wordpress/api-fetch';
import { __ } from '@wordpress/i18n';

/**
 * Main AI Panel Component
 *
 * @param {Object} props
 * @param {number} props.postId - The file post ID
 * @param {boolean} props.isAdmin - Whether user is admin
 * @param {boolean} props.isPro - Whether PRO license is active
 * @returns {JSX.Element}
 */
export default function AIPanelComponent( { postId, isAdmin = false, isPro = false } ) {
	// State management
	const [ activeTab, setActiveTab ] = useState( 'description' );
	const [ generatingDescription, setGeneratingDescription ] = useState( false );
	const [ generatedDescription, setGeneratedDescription ] = useState( null );
	const [ descriptionError, setDescriptionError ] = useState( null );

	const [ classifyingFile, setClassifyingFile ] = useState( false );
	const [ fileClassification, setFileClassification ] = useState( null );
	const [ classificationError, setClassificationError ] = useState( null );

	const [ searchQuery, setSearchQuery ] = useState( '' );
	const [ searchEnhancing, setSearchEnhancing ] = useState( false );
	const [ enhancedKeywords, setEnhancedKeywords ] = useState( null );
	const [ searchError, setSearchError ] = useState( null );

	/**
	 * Handle Generate Description Button Click
	 */
	const handleGenerateDescription = async () => {
		setGeneratingDescription( true );
		setDescriptionError( null );
		setGeneratedDescription( null );

		try {
			const response = await apiFetch( {
				path: '/sgoplus-ai/v1/generate-description',
				method: 'POST',
				data: {
					post_id: postId,
				},
			} );

			if ( response.success ) {
				setGeneratedDescription( response.data.description );
			} else {
				setDescriptionError( response.error.message || 'Failed to generate description' );
			}
		} catch ( error ) {
			setDescriptionError( error.message || 'Network error' );
		} finally {
			setGeneratingDescription( false );
		}
	};

	/**
	 * Handle Classify File Button Click
	 */
	const handleClassifyFile = async () => {
		setClassifyingFile( true );
		setClassificationError( null );
		setFileClassification( null );

		try {
			const response = await apiFetch( {
				path: '/sgoplus-ai/v1/classify-file',
				method: 'POST',
				data: {
					post_id: postId,
				},
			} );

			if ( response.success ) {
				setFileClassification( {
					tags: response.data.tags || [],
					confidence: response.data.confidence || 0.8,
				} );
			} else {
				setClassificationError( response.error.message || 'Failed to classify file' );
			}
		} catch ( error ) {
			setClassificationError( error.message || 'Network error' );
		} finally {
			setClassifyingFile( false );
		}
	};

	/**
	 * Handle Enhance Search Button Click
	 */
	const handleEnhanceSearch = async () => {
		if ( ! searchQuery.trim() ) {
			setSearchError( 'Please enter a search query' );
			return;
		}

		setSearchEnhancing( true );
		setSearchError( null );
		setEnhancedKeywords( null );

		try {
			const response = await apiFetch( {
				path: '/sgoplus-ai/v1/enhance-search',
				method: 'POST',
				data: {
					query: searchQuery,
				},
			} );

			if ( response.success ) {
				setEnhancedKeywords( response.data.keywords || [] );
			} else {
				setSearchError( response.error.message || 'Failed to enhance search' );
			}
		} catch ( error ) {
			setSearchError( error.message || 'Network error' );
		} finally {
			setSearchEnhancing( false );
		}
	};

	/**
	 * Copy text to clipboard
	 */
	const copyToClipboard = ( text ) => {
		navigator.clipboard.writeText( text ).then( () => {
			alert( 'Copied to clipboard!' );
		} );
	};

	return (
		<div className="sgoplus-ai-tabs-container">
			{/* Tab Headers */}
			<div className="sgoplus-ai-tab-headers" role="tablist">
				<button
					type="button"
					role="tab"
					aria-selected={ activeTab === 'description' }
					className={ `sgoplus-ai-tab-btn ${ activeTab === 'description' ? 'active' : '' }` }
					onClick={ () => setActiveTab( 'description' ) }
				>
					<span className="dashicons dashicons-editor-justify"></span>
					{ __( 'Description', 'sgoplus-file-share' ) }
				</button>
				<button
					type="button"
					role="tab"
					aria-selected={ activeTab === 'classification' }
					className={ `sgoplus-ai-tab-btn ${ activeTab === 'classification' ? 'active' : '' }` }
					onClick={ () => setActiveTab( 'classification' ) }
				>
					<span className="dashicons dashicons-category"></span>
					{ __( 'Classification', 'sgoplus-file-share' ) }
				</button>
				<button
					type="button"
					role="tab"
					aria-selected={ activeTab === 'search' }
					className={ `sgoplus-ai-tab-btn ${ activeTab === 'search' ? 'active' : '' }` }
					onClick={ () => setActiveTab( 'search' ) }
				>
					<span className="dashicons dashicons-search"></span>
					{ __( 'Enhance Search', 'sgoplus-file-share' ) }
				</button>
				<button
					type="button"
					role="tab"
					aria-selected={ activeTab === 'pro' }
					className={ `sgoplus-ai-tab-btn is-pro-tab ${ activeTab === 'pro' ? 'active' : '' }` }
					onClick={ () => setActiveTab( 'pro' ) }
				>
					<span className="dashicons dashicons-star-filled"></span>
					{ __( 'PRO: Analysis', 'sgoplus-file-share' ) }
				</button>
			</div>

			{/* Tab Content Panels */}
			<div className="sgoplus-ai-tab-content">
				{/* Panel 1: Generate Description */}
				<div className={ `sgoplus-ai-tab-pane ${ activeTab === 'description' ? 'active' : '' }` } role="tabpanel">
					<h3>
						<span className="dashicons dashicons-editor-justify" style={ { color: '#6c5ce7' } }></span>
						{ __( 'Generate Description', 'sgoplus-file-share' ) }
					</h3>
					<p className="description">
						{ __( 'Generate a professional AI-powered description for this file.', 'sgoplus-file-share' ) }
					</p>
					<div>
						<Button
							type="button"
							isPrimary
							onClick={ handleGenerateDescription }
							disabled={ generatingDescription || ! postId }
							className="sgoplus-ai-button"
						>
							{ generatingDescription ? (
								<>
									<Spinner />
									{ __( 'Generating...', 'sgoplus-file-share' ) }
								</>
							) : (
								__( 'Generate Description', 'sgoplus-file-share' )
							) }
						</Button>

						{ descriptionError && (
							<Notice status="error" isDismissible={ true }>
								{ descriptionError }
							</Notice>
						) }

						{ generatedDescription && (
							<div className="sgoplus-ai-result">
								<label htmlFor="sgoplus-ai-description-textarea" className="result-label">
									{ __( 'Generated Description:', 'sgoplus-file-share' ) }
								</label>
								<textarea
									id="sgoplus-ai-description-textarea"
									readOnly
									value={ generatedDescription }
									className="sgoplus-ai-textarea"
									rows={ 3 }
								/>
								<Button
									type="button"
									isSecondary
									onClick={ () => copyToClipboard( generatedDescription ) }
									className="sgoplus-ai-copy-btn"
								>
									{ __( 'Copy to Clipboard', 'sgoplus-file-share' ) }
								</Button>
							</div>
						) }
					</div>
				</div>

				{/* Panel 2: Classify File */}
				<div className={ `sgoplus-ai-tab-pane ${ activeTab === 'classification' ? 'active' : '' }` } role="tabpanel">
					<h3>
						<span className="dashicons dashicons-category" style={ { color: '#6c5ce7' } }></span>
						{ __( 'Classify File', 'sgoplus-file-share' ) }
					</h3>
					<p className="description">
						{ __( 'Get AI-suggested classification tags for this file.', 'sgoplus-file-share' ) }
					</p>
					<div>
						<Button
							type="button"
							isPrimary
							onClick={ handleClassifyFile }
							disabled={ classifyingFile || ! postId }
							className="sgoplus-ai-button"
						>
							{ classifyingFile ? (
								<>
									<Spinner />
									{ __( 'Classifying...', 'sgoplus-file-share' ) }
								</>
							) : (
								__( 'Classify File', 'sgoplus-file-share' )
							) }
						</Button>

						{ classificationError && (
							<Notice status="error" isDismissible={ true }>
								{ classificationError }
							</Notice>
						) }

						{ fileClassification && (
							<div className="sgoplus-ai-result">
								<p className="result-label">
									{ __( 'Suggested Tags (Confidence: ', 'sgoplus-file-share' ) }
									{ ( fileClassification.confidence * 100 ).toFixed( 0 ) }
									{ ')' }
								</p>
								<div className="sgoplus-ai-tags">
									{ fileClassification.tags.map( ( tag, index ) => (
										<span key={ index } className="sgoplus-ai-tag">
											{ tag }
										</span>
									) ) }
								</div>
								<Button
									type="button"
									isSecondary
									onClick={ () => copyToClipboard( fileClassification.tags.join( ', ' ) ) }
									className="sgoplus-ai-copy-btn"
								>
									{ __( 'Copy Tags', 'sgoplus-file-share' ) }
								</Button>
							</div>
						) }
					</div>
				</div>

				{/* Panel 3: Enhance Search */}
				<div className={ `sgoplus-ai-tab-pane ${ activeTab === 'search' ? 'active' : '' }` } role="tabpanel">
					<h3>
						<span className="dashicons dashicons-search" style={ { color: '#6c5ce7' } }></span>
						{ __( 'Enhance Search', 'sgoplus-file-share' ) }
					</h3>
					<p className="description">
						{ __( 'Expand your search query with related keywords.', 'sgoplus-file-share' ) }
					</p>
					<div>
						<div className="sgoplus-ai-input-group">
							<label htmlFor="sgoplus-ai-search-input" className="screen-reader-text">
								{ __( 'Search Query', 'sgoplus-file-share' ) }
							</label>
							<input
								id="sgoplus-ai-search-input"
								type="text"
								placeholder={ __( 'Enter search query...', 'sgoplus-file-share' ) }
								value={ searchQuery }
								onChange={ ( e ) => setSearchQuery( e.target.value ) }
								className="sgoplus-ai-input"
								disabled={ searchEnhancing }
							/>

							<Button
								type="button"
								isPrimary
								onClick={ handleEnhanceSearch }
								disabled={ searchEnhancing || ! searchQuery.trim() }
								className="sgoplus-ai-button"
							>
								{ searchEnhancing ? (
									<Spinner />
								) : (
									__( 'Enhance', 'sgoplus-file-share' )
								) }
							</Button>
						</div>

						{ searchError && (
							<Notice status="error" isDismissible={ true }>
								{ searchError }
							</Notice>
						) }

						{ enhancedKeywords && (
							<div className="sgoplus-ai-result">
								<p className="result-label">
									{ __( 'Related Keywords:', 'sgoplus-file-share' ) }
								</p>
								<div className="sgoplus-ai-keywords">
									{ enhancedKeywords.map( ( keyword, index ) => (
										<span key={ index } className="sgoplus-ai-keyword">
											{ keyword }
										</span>
											) ) }
								</div>
								<Button
									type="button"
									isSecondary
									onClick={ () => copyToClipboard( enhancedKeywords.join( ', ' ) ) }
									className="sgoplus-ai-copy-btn"
								>
									{ __( 'Copy Keywords', 'sgoplus-file-share' ) }
								</Button>
							</div>
						) }
					</div>
				</div>

				{/* Panel 4: PRO Advanced Content Analysis (Static Placeholder) */}
				<div className={ `sgoplus-ai-tab-pane ${ activeTab === 'pro' ? 'active' : '' }` } role="tabpanel" style={ { minHeight: '180px' } }>
					{ ! isPro && (
						<div className="sgoplus-ai-pro-lock">
							<div className="sgoplus-ai-pro-lock-title">
								<span className="dashicons dashicons-lock"></span>
								{ __( 'PRO Feature Locked', 'sgoplus-file-share' ) }
							</div>
							<p style={ { fontSize: '12.5px', margin: '0 0 12px 0', color: '#475569', lineHeight: '1.4' } }>
								{ __( 'Unlock advanced AI-powered text summary, subject analysis and keyword extraction.', 'sgoplus-file-share' ) }
							</p>
							<a 
								href="https://sgoplus.one/siteservices/wp-file-share/" 
								target="_blank" 
								rel="noopener noreferrer"
								className="sgoplus-ai-pro-lock-btn"
							>
								{ __( 'Upgrade to PRO', 'sgoplus-file-share' ) }
							</a>
						</div>
					) }
					
					<h3>
						<span className="dashicons dashicons-star-filled" style={ { color: '#f59e0b' } }></span>
						{ __( 'PRO: Content Analysis', 'sgoplus-file-share' ) }
					</h3>
					<p className="description">
						{ __( 'Deeply analyze document content to extract key summaries, subject classification, and custom taxonomy suggestions.', 'sgoplus-file-share' ) }
					</p>

					<div>
						{ isPro && (
							<div style={ { marginBottom: '12px', padding: '8px', background: '#ecfdf5', border: '1px solid #a7f3d0', borderRadius: '6px', fontSize: '12px', color: '#065f46', display: 'flex', alignItems: 'center', gap: '6px' } }>
								<span className="dashicons dashicons-yes-alt" style={ { color: '#059669', fontSize: '16px', width: '16px', height: '16px' } }></span>
								{ __( 'PRO License Active. Feature placeholder ready.', 'sgoplus-file-share' ) }
							</div>
						) }

						<Button
							type="button"
							isPrimary
							disabled={ true }
							className="sgoplus-ai-button"
						>
							{ __( 'Analyze Content', 'sgoplus-file-share' ) }
						</Button>
					</div>
				</div>
			</div>
		</div>
	);
}

// Mount the component to the DOM
document.addEventListener( 'DOMContentLoaded', () => {
	const container = document.getElementById( 'sgoplus-ai-panel-root' );
	if ( container ) {
		const postId = window.sgoplusFsAiData?.postId ? parseInt( window.sgoplusFsAiData.postId, 10 ) : 0;
		const isAdmin = window.sgoplusFsAiData?.isAdmin === true;
		const isPro = window.sgoplusFsAiData?.isPro === true;

		if ( createRoot ) {
			const root = createRoot( container );
			root.render( wp.element.createElement( AIPanelComponent, { postId, isAdmin, isPro } ) );
		} else if ( render ) {
			render( wp.element.createElement( AIPanelComponent, { postId, isAdmin, isPro } ), container );
		}
	}
} );
