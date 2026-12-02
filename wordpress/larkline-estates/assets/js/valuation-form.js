/* Larkline Estates: the three-step valuation form.
   Steps and validation run in the browser; the last step posts to the REST
   route that the "Larkline valuation form" snippet registers.
   Every label is real text in the HTML, so a translation plugin finds it and
   this file only switches which one is shown.
   The security token is fetched fresh at submit time, so a cached page can
   never serve an expired one to a real visitor. */
(function () {
	"use strict";

	var form = document.getElementById("valuation");
	if (!form) return;

	var config = window.larklineForm || {};
	var nextBtn = form.querySelector("[data-next]");
	var backBtn = form.querySelector("[data-back]");
	var label = form.querySelector("[data-step-label]");
	var nav = form.querySelector("[data-form-nav]");
	var failure = form.querySelector("[data-send-error]");
	var labels = {
		next: form.querySelector('[data-label="next"]'),
		send: form.querySelector('[data-label="send"]'),
		sending: form.querySelector('[data-label="sending"]')
	};
	var stepTemplate = label ? label.textContent.trim() : "";
	var required = { 1: ["street", "city"], 2: [], 3: ["name", "phone", "email"] };

	function showLabel(which) {
		Object.keys(labels).forEach(function (key) {
			if (labels[key]) labels[key].hidden = key !== which;
		});
	}

	function setStep(n) {
		form.dataset.step = n;
		if (n === "done") { nav.hidden = true; return; }
		if (label && stepTemplate) label.textContent = stepTemplate.replace("%s", n);
		backBtn.hidden = n === 1;
		showLabel(n === 3 ? "send" : "next");
	}

	function valid(n) {
		var ok = true;
		required[n].forEach(function (name) {
			var field = form.elements[name];
			if (!field) return;
			var value = field.value.trim();
			var good = value !== "" && (field.type !== "email" || /.+@.+\..+/.test(value));
			field.setAttribute("aria-invalid", good ? "false" : "true");
			var err = document.getElementById("e-" + name);
			if (err) err.hidden = good;
			if (!good && ok) { field.focus(); ok = false; }
		});
		return ok;
	}

	function send() {
		showLabel("sending");
		nextBtn.disabled = true;
		if (failure) failure.hidden = true;

		fetch(config.tokenUrl, { credentials: "same-origin", headers: { Accept: "application/json" } })
			.then(function (r) { return r.json(); })
			.then(function (token) {
				var data = new FormData(form);
				data.append("token", (token && token.token) || "");
				return fetch(config.submitUrl, {
					method: "POST",
					credentials: "same-origin",
					headers: { Accept: "application/json" },
					body: data
				});
			})
			.then(function (r) {
				if (!r.ok) throw new Error("rejected");
				return r.json();
			})
			.then(function () { setStep("done"); })
			.catch(function () {
				nextBtn.disabled = false;
				showLabel("send");
				if (failure) failure.hidden = false;
			});
	}

	form.addEventListener("submit", function (e) {
		e.preventDefault();
		var n = Number(form.dataset.step);
		if (!valid(n)) return;
		if (n < 3) { setStep(n + 1); return; }
		send();
	});

	backBtn.addEventListener("click", function () {
		setStep(Number(form.dataset.step) - 1);
	});

	form.addEventListener("input", function (e) {
		if (e.target.getAttribute("aria-invalid") !== "true") return;
		if (e.target.value.trim() === "") return;
		e.target.setAttribute("aria-invalid", "false");
		var err = document.getElementById("e-" + e.target.name);
		if (err) err.hidden = true;
	});

	setStep(1);
})();
