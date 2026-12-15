import { bindings, defineConfig } from "cf/config";
import * as entrypoint from "./src/index.ts" with { type: "cf-worker" };

export default defineConfig({
	accountId: "184a5764f92edbb79776f0b9d923ebda",
	worker: {
		name: "geonusainstitute",
		compatibilityDate: "2026-12-05",
		compatibilityFlags: ["nodejs_compat"],
		entrypoint,
		observability: {
			enabled: true,
			headSamplingRate: 1,
			logs: {
				enabled: true,
			},
			traces: {
				enabled: true,
			},
		},
		env: {
			UPSTREAM_ORIGIN: bindings.text(
				"https://robin-identify-amend-apartments.trycloudflare.com",
			),
		},
	},
});
