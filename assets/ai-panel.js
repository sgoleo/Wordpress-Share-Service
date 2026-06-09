/**
 * SGOplus AI Panel — React Component for AI Features UI
 *
 * Provides user interface for:
 * - Generate Description
 * - Classify File
 * - Enhance Search
 */

const { Button, Spinner, Notice, Panel, PanelBody } = wp.components;
const { useState } = wp.element;
const apiFetch = wp.apiFetch;

/**
 * Main AI Panel Component
 *
 * @param {Object} props
 * @param {number} props.postId - The file post ID
 * @param {boolean} props.isAdmin - Whether user is admin
 * @returns {JSX.Element}
 */
export default function AIPanelComponent( { postId, isAdmin = false } ) {
	// State management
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
		<Panel className="sgoplus-ai-panel">
			<PanelBody title="AI Features" initialOpen={ true }>
				{/* Generate Description Section */ }
				<div className="sgoplus-ai-section">
					<h3>{ wp.i18n.__( 'Generate Description', 'sgoplus-file-share' ) }</h3>
					<p className="description">
						{ wp.i18n.__( 'Generate a professional AI-powered description for this file.', 'sgoplus-file-share' ) }
					</p>

					<Button
						isPrimary
						onClick={ handleGenerateDescription }
						disabled={ generatingDescription || ! postId }
						className="sgoplus-ai-button"
					>
						{ generatingDescription ? (
							<>
								<Spinner />
								{ wp.i18n.__( 'Generating...', 'sgoplus-file-share' ) }
							</>
						) : (
							wp.i18n.__( 'Generate Description', 'sgoplus-file-share' )
						) }
					</Button>

					{ descriptionError && (
						<Notice status="error" isDismissible={ true }>
							{ descriptionError }
						</Notice>
					) }

					{ generatedDescription && (
						<div className="sgoplus-ai-result">
							<p className="result-label">
								{ wp.i18n.__( 'Generated Description:', 'sgoplus-file-share' ) }
							</p>
							<textarea
								readOnly
								value={ generatedDescription }
								className="sgoplus-ai-textarea"
								rows={ 4 }
							/>
							<Button
								isSecondary
								onClick={ () => copyToClipboard( generatedDescription ) }
								className="sgoplus-ai-copy-btn"
							>
								{ wp.i18n.__( 'Copy to Clipboard', 'sgoplus-file-share' ) }
							</Button>
						</div>
					) }
				</div>

				<hr className="sgoplus-ai-divider" />

				{/* Classify File Section */ }
				<div className="sgoplus-ai-section">
					<h3>{ wp.i18n.__( 'Classify File', 'sgoplus-file-share' ) }</h3>
					<p className="description">
						{ wp.i18n.__( 'Get AI-suggested classification tags for this file.', 'sgoplus-file-share' ) }
					</p>

					<Button
						isPrimary
						onClick={ handleClassifyFile }
						disabled={ classifyingFile || ! postId }
						className="sgoplus-ai-button"
					>
						{ classifyingFile ? (
							<>
								<Spinner />
								{ wp.i18n.__( 'Classifying...', 'sgoplus-file-share' ) }
							</>
						) : (
							wp.i18n.__( 'Classify File', 'sgoplus-file-share' )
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
								{ wp.i18n.__( 'Suggested Tags (Confidence: ', 'sgoplus-file-share' ) }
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
								isSecondary
								onClick={ () => copyToClipboard( fileClassification.tags.join( ', ' ) ) }
								className="sgoplus-ai-copy-btn"
							>
								{ wp.i18n.__( 'Copy Tags', 'sgoplus-file-share' ) }
							</Button>
						</div>
					) }
				</div>

				<hr className="sgoplus-ai-divider" />

				{/* Enhance Search Section */ }
				<div className="sgoplus-ai-section">
					<h3>{ wp.i18n.__( 'Enhance Search', 'sgoplus-file-share' ) }</h3>
					<p className="description">
						{ wp.i18n.__( 'Expand your search query with related keywords.', 'sgoplus-file-share' ) }
					</p>

					<input
						type="text"
						placeholder={ wp.i18n.__( 'Enter search query...', 'sgoplus-file-share' ) }
						value={ searchQuery }
						onChange={ ( e ) => setSearchQuery( e.target.value ) }
						className="sgoplus-ai-input"
						disabled={ searchEnhancing }
					/>

					<Button
						isPrimary
						onClick={ handleEnhanceSearch }
						disabled={ searchEnhancing || ! searchQuery.trim() }
						className="sgoplus-ai-button"
					>
						{ searchEnhancing ? (
							<>
								<Spinner />
								{ wp.i18n.__( 'Enhancing...', 'sgoplus-file-share' ) }
							</>
						) : (
							wp.i18n.__( 'Enhance Search', 'sgoplus-file-share' )
						) }
					</Button>

					{ searchError && (
						<Notice status="error" isDismissible={ true }>
							{ searchError }
						</Notice>
					) }

					{ enhancedKeywords && (
						<div className="sgoplus-ai-result">
							<p className="result-label">
								{ wp.i18n.__( 'Related Keywords:', 'sgoplus-file-share' ) }
							</p>
							<div className="sgoplus-ai-keywords">
								{ enhancedKeywords.map( ( keyword, index ) => (
									<span key={ index } className="sgoplus-ai-keyword">
										{ keyword }
									</span>
								) ) }
							</div>
							<Button
								isSecondary
								onClick={ () => copyToClipboard( enhancedKeywords.join( ', ' ) ) }
								className="sgoplus-ai-copy-btn"
							>
								{ wp.i18n.__( 'Copy Keywords', 'sgoplus-file-share' ) }
							</Button>
						</div>
					) }
				</div>
			</PanelBody>
		</Panel>
	);
}
