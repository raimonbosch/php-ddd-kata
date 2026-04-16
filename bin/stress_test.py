import json
import requests
import time
import argparse
import sys
from concurrent.futures import ThreadPoolExecutor, as_completed
from collections import Counter

def load_urls(filename, iterations):
    try:
        with open(filename, 'r') as f:
            data = json.load(f)
            host = data['request']['host']
            base_urls = [f"{host}{url}" for url in data['urls']]
            return base_urls * iterations
    except Exception as e:
        print(f"❌ Error loading file: {e}")
        exit(1)

def fetch_url(url, session, delay_ms):
    try:
        # Convert ms to seconds for time.sleep
        if delay_ms > 0:
            time.sleep(delay_ms / 1000.0)
            
        response = session.get(url, timeout=10)
        return response.status_code
    except Exception:
        return "Error"

def run_stress_test(filename, threads, iterations, delay_ms):
    urls = load_urls(filename, iterations)
    total_urls = len(urls)
    results = []
    
    print(f"🚀 Testing {total_urls} total requests...")
    print(f"🧵 Threads: {threads} | Iterations: {iterations} | Delay: {delay_ms}ms")
    print("-" * 40)
    
    start_time = time.time()

    with requests.Session() as session:
        adapter = requests.adapters.HTTPAdapter(pool_connections=threads, pool_maxsize=threads)
        session.mount('http://', adapter)
        session.mount('https://', adapter)

        with ThreadPoolExecutor(max_workers=threads) as executor:
            # Passing the millisecond delay
            future_to_url = {executor.submit(fetch_url, url, session, delay_ms): url for url in urls}
            
            for i, future in enumerate(as_completed(future_to_url), 1):
                results.append(future.result())
                
                if i % 100 == 0 or i == total_urls:
                    percent = (i / total_urls) * 100
                    current_success = results.count(200)
                    current_errors = i - current_success
                    
                    sys.stdout.write(
                        f"\r[Progress: {i}/{total_urls} ({percent:.1f}%)] "
                        f"✅ OK: {current_success} | ❌ Fail: {current_errors}"
                    )
                    sys.stdout.flush()

    total_time = time.time() - start_time
    stats = Counter(results)

    print("\n" + "="*35)
    print(f"🏁 BENCHMARK COMPLETE")
    print("="*35)
    print(f"Total Time:      {total_time:.2f}s")
    print(f"Requests/sec:    {total_urls / total_time:.2f} rps")
    print(f"Success (200):   {stats.get(200, 0)}")
    
    errors = {k: v for k, v in stats.items() if k != 200}
    if errors:
        print("\n⚠️  ERROR BREAKDOWN:")
        for code, count in errors.items():
            print(f"  - {code}: {count}")

if __name__ == "__main__":
    parser = argparse.ArgumentParser(description="Python Multithreaded Load Tester")
    parser.add_argument("-f", "--file", type=str, required=True, help="Path to JSON file")
    parser.add_argument("-t", "--threads", type=int, default=10, help="Number of concurrent threads")
    parser.add_argument("-i", "--iterations", type=int, default=1, help="Number of times to cycle through URLs")
    # Argument is now explicitly labeled as ms
    parser.add_argument("-d", "--delay", type=float, default=15, help="Wait time (ms) before each request")

    args = parser.parse_args()
    run_stress_test(args.file, args.threads, args.iterations, args.delay)