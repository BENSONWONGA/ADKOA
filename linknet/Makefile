VERSION ?= 0.1.0
BIN     := bin/linknet
LDFLAGS := -s -w -X main.version=$(VERSION)

.PHONY: build test vet race selftest cross clean

build:
	mkdir -p bin
	go build -trimpath -ldflags "$(LDFLAGS)" -o $(BIN) ./cmd/linknet

test:
	go test ./... -count=1 -timeout 120s

vet:
	go vet ./...

race:
	go test ./... -race -count=1 -timeout 180s

selftest: build
	./$(BIN) selftest

# 交叉编译（Linux 为正式支持平台；其他平台仅保证编译通过）
cross:
	mkdir -p bin
	GOOS=linux   GOARCH=amd64 go build -trimpath -ldflags "$(LDFLAGS)" -o bin/linknet-linux-amd64 ./cmd/linknet
	GOOS=linux   GOARCH=arm64 go build -trimpath -ldflags "$(LDFLAGS)" -o bin/linknet-linux-arm64 ./cmd/linknet
	GOOS=darwin  GOARCH=arm64 go build -trimpath -ldflags "$(LDFLAGS)" -o bin/linknet-darwin-arm64 ./cmd/linknet
	GOOS=windows GOARCH=amd64 go build -trimpath -ldflags "$(LDFLAGS)" -o bin/linknet-windows-amd64.exe ./cmd/linknet

clean:
	rm -rf bin
