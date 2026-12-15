import { expect, it } from "vite-plus/test";
import { buildUpstreamUrl, rewriteLocationHeader } from "../src/index";

it("preserves pathname and query string when mapping upstream URL", () => {
	const mapped = buildUpstreamUrl(
		"https://geonusainstitute.example.workers.dev/atlas?province=jawa-barat",
		"https://tunnel-origin.trycloudflare.com",
	);
	expect(mapped.toString()).toBe(
		"https://tunnel-origin.trycloudflare.com/atlas?province=jawa-barat",
	);
});

it("rewrites upstream origin in Location redirects back to public Worker origin", () => {
	const rewritten = rewriteLocationHeader(
		"https://tunnel-origin.trycloudflare.com/login",
		"https://tunnel-origin.trycloudflare.com",
		"https://geonusainstitute.example.workers.dev",
	);
	expect(rewritten).toBe("https://geonusainstitute.example.workers.dev/login");
});
