/* Larkline Estates: the password screen.
   Two conveniences, neither of which gates the form. The strength reading is
   WordPress's own, so an agent sees the same judgement here as in wp-admin,
   and the suggestions are passphrases generated in the browser.
   Every word a person reads is already in the HTML; this file only moves it. */
(function () {
	"use strict";

	var form = document.querySelector("[data-password-form]");
	if (!form) return;

	var pw = form.querySelector("#larkline-new-password");
	var repeat = form.querySelector("#larkline-new-password-repeat");
	if (!pw || !repeat) return;

	/* ---------- strength, scored by WordPress ---------- */
	var strength = form.querySelector("[data-strength]");
	var readout = form.querySelector("[data-strength-readout]");
	var labels = {};

	form.querySelectorAll("[data-strength-label]").forEach(function (el) {
		labels[el.getAttribute("data-strength-label")] = el.textContent.trim();
	});

	function available() {
		return !!(window.wp && window.wp.passwordStrength);
	}

	function level() {
		var blacklist = (window.larklinePassword && window.larklinePassword.blacklist) || [];
		var score = window.wp.passwordStrength.meter(pw.value, blacklist, repeat.value);

		if (score === 5) return "mismatch";
		if (score >= 4) return "strong";
		if (score === 3) return "good";
		if (score === 2) return "bad";
		return "short";
	}

	function showStrength() {
		if (!strength || !available()) return;

		if (!pw.value) {
			strength.hidden = true;
			strength.removeAttribute("data-level");
			if (readout) readout.textContent = "";
			return;
		}

		var key = level();
		strength.hidden = false;
		strength.setAttribute("data-level", key);
		if (readout) readout.textContent = labels[key] || "";
	}

	pw.addEventListener("input", showStrength);
	repeat.addEventListener("input", showStrength);

	/* ---------- suggestions, generated here and never sent anywhere ---------- */
	var box = form.querySelector("[data-suggestions]");
	var list = form.querySelector("[data-suggestion-list]");
	var again = form.querySelector("[data-suggest-more]");
	var words = (window.larklinePassword && window.larklinePassword.words) || [];

	function pick(max) {
		/* crypto, not Math.random: a suggested password should be worth taking. */
		var out = new Uint32Array(1);
		window.crypto.getRandomValues(out);
		return out[0] % max;
	}

	function passphrase() {
		var parts = [];
		for (var i = 0; i < 4; i++) parts.push(words[pick(words.length)]);
		return parts.join("-") + "-" + String(pick(90) + 10);
	}

	function use(value) {
		pw.value = value;
		repeat.value = value;
		showStrength();
		pw.focus();
	}

	function fill() {
		if (!list) return;
		list.textContent = "";

		for (var i = 0; i < 3; i++) {
			var phrase = passphrase();
			var item = document.createElement("li");
			var button = document.createElement("button");
			button.type = "button";
			button.className = "choice password-suggestion";
			button.textContent = phrase;
			button.addEventListener("click", function (e) {
				use(e.currentTarget.textContent);
			});
			item.appendChild(button);
			list.appendChild(item);
		}
	}

	if (box && list && words.length && window.crypto && window.crypto.getRandomValues) {
		box.hidden = false;
		fill();
		if (again) again.addEventListener("click", fill);
	}
})();
