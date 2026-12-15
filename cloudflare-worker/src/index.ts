import { env } from "cloudflare:workers";

export function buildUpstreamUrl(requestUrl: string, upstreamOrigin: string): URL {
	const incoming = new URL(requestUrl);
	const upstream = new URL(upstreamOrigin);
	upstream.pathname = incoming.pathname;
	upstream.search = incoming.search;
	return upstream;
}

export function rewriteLocationHeader(
	location: string,
	upstreamOrigin: string,
	publicOrigin: string,
): string {
	if (location.startsWith(upstreamOrigin)) {
		return publicOrigin + location.slice(upstreamOrigin.length);
	}
	return location;
}

export default {
	async fetch(request: Request): Promise<Response> {
		let upstreamOrigin: string;
		try {
			upstreamOrigin = new URL(env.UPSTREAM_ORIGIN).origin;
		} catch (error) {
			console.error(
				JSON.stringify({
					event: "invalid_upstream_origin",
					error: error instanceof Error ? error.message : String(error),
				}),
			);
			return Response.json(
				{ error: "Upstream tunnel is not configured." },
				{ status: 500 },
			);
		}

		const incomingUrl = new URL(request.url);
		const upstreamUrl = buildUpstreamUrl(request.url, upstreamOrigin);

		const headers = new Headers(request.headers);
		headers.delete("host");
		headers.set("x-forwarded-host", incomingUrl.host);
		headers.set("x-forwarded-proto", incomingUrl.protocol.replace(":", ""));

		const hasBody = request.method !== "GET" && request.method !== "HEAD";

		try {
			const upstreamResponse = await fetch(upstreamUrl.toString(), {
				method: request.method,
				headers,
				body: hasBody ? request.body : undefined,
				redirect: "manual",
			});

			const responseHeaders = new Headers(upstreamResponse.headers);
			const location = responseHeaders.get("location");
			if (location) {
				responseHeaders.set(
					"location",
					rewriteLocationHeader(location, upstreamOrigin, incomingUrl.origin),
				);
			}

			return new Response(upstreamResponse.body, {
				status: upstreamResponse.status,
				statusText: upstreamResponse.statusText,
				headers: responseHeaders,
			});
		} catch (error) {
			console.error(
				JSON.stringify({
					event: "upstream_fetch_failed",
					path: incomingUrl.pathname,
					error: error instanceof Error ? error.message : String(error),
				}),
			);
			return Response.json(
				{
					error: "GEONUSA origin tunnel is currently unreachable.",
				},
				{ status: 502 },
			);
		}
	},
} satisfies ExportedHandler;
