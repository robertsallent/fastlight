/**
 * Lector de texto mediante la API de síntesis de voz del navegador.
 *
 * Para usarlo, incluye /js/TextReader.js y añade la clase readable al
 * elemento que se va a leer. El clic inicia o detiene la lectura. Con
 * data-event="dblclick" se usa el doble clic y con data-info se puede
 * personalizar el nombre del evento en la ayuda del elemento.
 *
 * El lector toma el idioma de <html lang>. data-voice permite elegir una
 * voz por su índice. Los descendientes con aria-hidden="true" se omiten.
 *
 * El motor recibe fragmentos cortos para evitar que rechace o corte una
 * solicitud larga. Cada fragmento se envía cuando termina el anterior.
 *
 * @author Robert Sallent
 */

/**
 * @typedef {Object} TextReaderPlayback
 * @property {string[]} fragments Fragmentos de la lectura, en su orden original.
 * @property {number} index Posición del fragmento en curso.
 * @property {string} lang Idioma del texto.
 * @property {SpeechSynthesisVoice|undefined} voice Voz elegida para la lectura.
 * @property {SpeechSynthesisUtterance|null} utterance Petición de voz en curso.
 */

class TextReader{
	/** @type {TextReaderPlayback|null} */
	#playback = null;

	/**
	 * Configura la voz y sus parámetros de reproducción.
	 *
	 * @param {number|string|null} voiceIndex Índice de la voz o null para elegirla por idioma.
	 * @param {number} pitch Tono de la voz, de 0 a 2.
	 * @param {number} rate Velocidad, de 0.1 a 10.
	 * @param {number} volume Volumen, de 0 a 1.
	 */
	constructor(voiceIndex = null, pitch = 1, rate = 1, volume = 1){
		this.voiceIndex = voiceIndex;
		this.pitch = pitch;
		this.rate = rate;
		this.volume = volume;
	}

	/**
	 * Inicia una lectura. Una nueva solicitud sustituye la que estuviera en curso.
	 *
	 * @param {string} [text] Texto que se va a leer.
	 * @returns {TextReader} El propio lector.
	 */
	read(text = ''){
		this.stopReading();

		if(!window.speechSynthesis || !window.SpeechSynthesisUtterance)
			return this;

		const fragments = TextReader.#splitText(text);
		if(!fragments.length)
			return this;

		const lang = document.documentElement.lang || 'es';
		const voices = window.speechSynthesis.getVoices();
		const voice = voices[this.voiceIndex] ?? voices[this.getBestVoiceIndex(voices, lang)];

		this.#playback = {fragments, index: 0, lang, voice, utterance: null};
		this.#speakNext(this.#playback);
		return this;
	}

	/**
	 * Envía el fragmento actual y espera a que termine para avanzar.
	 *
	 * @param {TextReaderPlayback} playback Lectura a la que pertenece el fragmento.
	 * @returns {void}
	 */
	#speakNext(playback){
		const text = playback.fragments[playback.index];
		if(text === undefined){
			this.#playback = null;
			return;
		}

		const utterance = new window.SpeechSynthesisUtterance(text);
		playback.utterance = utterance;
		utterance.lang = playback.lang;
		utterance.pitch = this.pitch;
		utterance.rate = this.rate;
		utterance.volume = this.volume;

		// Algunas voces se cargan después de abrir la página. Si todavía no hay
		// voces, el navegador puede elegir una a partir del idioma.
		if(playback.voice)
			utterance.voice = playback.voice;

		// cancel() puede producir eventos tardíos. Solo actúa el fragmento vigente.
		const isCurrent = () => this.#playback === playback && playback.utterance === utterance;

		utterance.addEventListener('end', () => {
			if(!isCurrent())
				return;

			playback.index++;
			this.#speakNext(playback);
		}, {once: true});

		utterance.addEventListener('error', event => {
			if(!isCurrent())
				return;

			if(event.error === 'text-too-long'){
				// Si esta voz impone un límite menor, subdivide solo el tramo rechazado.
				const shorter = TextReader.#splitText(text, Math.max(2, Math.floor(text.length / 2)));
				if(shorter.length > 1){
					playback.fragments.splice(playback.index, 1, ...shorter);
					this.#speakNext(playback);
					return;
				}
			}

			// Ante cualquier otro error, permite iniciar otra lectura.
			this.#playback = null;
		}, {once: true});

		try{
			window.speechSynthesis.speak(utterance);
		}catch(error){
			this.#playback = null;
			throw error;
		}
	}

	/**
	 * Divide el texto en fragmentos de hasta 160 unidades UTF-16 por defecto.
	 * Prioriza los finales de frase y, después, los espacios entre palabras.
	 *
	 * @param {string} text Texto completo.
	 * @param {number} limit Longitud máxima de cada fragmento, como mínimo 2.
	 * @returns {string[]} Fragmentos ordenados y sin espacios alrededor.
	 */
	static #splitText(text, limit = 160){
		const normalized = text.trim().replace(/\s+/g, ' ');
		const fragments = [];
		let start = 0;

		while(normalized.length - start > limit){
			const candidate = normalized.slice(start, start + limit + 1);
			const sentence = [...candidate.matchAll(/[.!?…]+["'”’»)\]]*(?= )/g)].pop();
			const sentenceEnd = sentence ? sentence.index + sentence[0].length : 0;
			const wordEnd = candidate.lastIndexOf(' ');
			let end = start + (wordEnd > 0 ? wordEnd : limit);

			if(sentenceEnd >= limit / 2)
				end = start + sentenceEnd;

			// Una palabra muy larga puede requerir un corte sin espacio. Si el
			// corte cae entre las dos mitades de un carácter Unicode, retrocede.
			if(/[\uD800-\uDBFF][\uDC00-\uDFFF]/.test(normalized.slice(end - 1, end + 1)))
				end--;

			fragments.push(normalized.slice(start, end));
			start = normalized[end] === ' ' ? end + 1 : end;
		}

		if(start < normalized.length)
			fragments.push(normalized.slice(start));

		return fragments;
	}

	/** @returns {number|string|null} Índice configurado, o null si se elige por idioma. */
	getVoiceIndex(){
		return this.voiceIndex;
	}

	/** @returns {boolean} Indica si queda una lectura en curso. */
	get reading(){
		return this.#playback !== null;
	}

	/** @returns {boolean} Estado de la lectura en curso. */
	isReading(){
		return this.reading;
	}

	/**
	 * Detiene la lectura y descarta sus fragmentos pendientes.
	 *
	 * @returns {void}
	 */
	stopReading(){
		if(!this.#playback)
			return;

		this.#playback = null;
		window.speechSynthesis.cancel();
	}

	/**
	 * Selecciona la voz que se usará en la próxima lectura.
	 *
	 * @param {number|string|null} voiceIndex Índice de voz o null para volver al idioma de la página.
	 * @returns {TextReader} El propio lector.
	 */
	changeVoice(voiceIndex){
		this.voiceIndex = voiceIndex;
		return this;
	}

	/**
	 * Busca una voz para el idioma completo y después para su idioma principal.
	 *
	 * @param {SpeechSynthesisVoice[]} voices Voces del navegador.
	 * @param {string} lang Etiqueta de idioma de la página.
	 * @returns {number} Índice elegido, o 0 si falta una voz coincidente.
	 */
	getBestVoiceIndex(voices = window.speechSynthesis?.getVoices() ?? [], lang = document.documentElement.lang || 'es'){
		const pageLang = lang.toLowerCase();
		const exact = voices.findIndex(voice => voice.lang.toLowerCase() === pageLang);
		if(exact !== -1)
			return exact;

		const language = pageLang.split('-')[0];
		const partial = voices.findIndex(voice => voice.lang.toLowerCase().split('-')[0] === language);
		return partial === -1 ? 0 : partial;
	}
}

/**
 * Extrae el texto del elemento sin los fragmentos marcados con aria-hidden.
 *
 * @param {Element} element Elemento que se va a leer.
 * @returns {string} Texto para el lector.
 */
function getVisibleText(element){
	if(element.closest('[aria-hidden="true"]'))
		return '';

	if(!element.children.length)
		return element.textContent.trim();

	let text = '';
	for(const child of element.childNodes){
		if(child.nodeType === Node.TEXT_NODE)
			text += child.textContent;
		else if(child.nodeType === Node.ELEMENT_NODE)
			text += ' ' + getVisibleText(child);
	}
	return text.trim();
}

window.addEventListener('load', () => {
	const textReader = new TextReader();

	for(const element of document.querySelectorAll('.readable')){
		const eventName = element.dataset.event ?? 'click';
		const infoEvent = element.dataset.info ?? eventName;
		element.title = "Haz '" + infoEvent + "' para reproducir el texto mediante voz";

		element.addEventListener(eventName, () => {
			if(textReader.isReading()){
				textReader.stopReading();
				return;
			}

			if(element.dataset.voice !== undefined)
				textReader.changeVoice(element.dataset.voice);

			textReader.read(getVisibleText(element));
		});
	}
});
