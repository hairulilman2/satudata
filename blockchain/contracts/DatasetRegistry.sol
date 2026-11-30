// SPDX-License-Identifier: MIT
pragma solidity ^0.8.24;

/// @title DatasetRegistry
/// @notice Mencatat hash data dan berkas unduhan Satu Data Sulteng saat dipublikasikan.
///         Data asli tetap di database; hanya hash dan aksi yang masuk ke chain.
contract DatasetRegistry {
    /// Published/Unpublished: hash isi data yang dipublikasikan. FilePublished: SHA-256 berkas CSV unduhan.
    enum Action { None, Published, Unpublished, FilePublished }

    struct Entry {
        bytes32 dataHash;
        Action action;
        uint64 timestamp;
        address publisher;
    }

    address public owner;
    mapping(address => bool) public publishers;
    mapping(uint256 => Entry[]) private entries;

    event Anchored(
        uint256 indexed submissionId,
        uint256 indexed datasetId,
        bytes32 dataHash,
        Action action,
        address publisher,
        uint64 timestamp
    );
    /// Arsip isi berkas CSV (gzip) per bagian. Hanya di log (tidak di storage), dibaca ulang lewat eth_getLogs.
    event FileArchived(
        uint256 indexed submissionId,
        uint256 indexed datasetId,
        bytes32 fileHash,
        uint16 part,
        uint16 parts,
        bytes data
    );
    event PublisherChanged(address indexed account, bool allowed);

    error NotOwner();
    error NotPublisher();
    error InvalidAction();
    error InvalidPart();

    modifier onlyOwner() {
        if (msg.sender != owner) revert NotOwner();
        _;
    }

    modifier onlyPublisher() {
        if (!publishers[msg.sender]) revert NotPublisher();
        _;
    }

    constructor() {
        owner = msg.sender;
        publishers[msg.sender] = true;
        emit PublisherChanged(msg.sender, true);
    }

    function setPublisher(address account, bool allowed) external onlyOwner {
        publishers[account] = allowed;
        emit PublisherChanged(account, allowed);
    }

    function anchor(uint256 submissionId, uint256 datasetId, bytes32 dataHash, Action action)
        external
        onlyPublisher
    {
        if (action == Action.None) revert InvalidAction();

        entries[submissionId].push(Entry(dataHash, action, uint64(block.timestamp), msg.sender));
        emit Anchored(submissionId, datasetId, dataHash, action, msg.sender, uint64(block.timestamp));
    }

    /// @param fileHash SHA-256 berkas CSV asli (sebelum gzip); data = potongan ke-`part` dari `parts` hasil gzip.
    function archiveFile(
        uint256 submissionId,
        uint256 datasetId,
        bytes32 fileHash,
        uint16 part,
        uint16 parts,
        bytes calldata data
    ) external onlyPublisher {
        if (parts == 0 || part >= parts || data.length == 0) revert InvalidPart();

        emit FileArchived(submissionId, datasetId, fileHash, part, parts, data);
    }

    function entryCount(uint256 submissionId) external view returns (uint256) {
        return entries[submissionId].length;
    }

    function entryAt(uint256 submissionId, uint256 index)
        external
        view
        returns (bytes32 dataHash, Action action, uint64 timestamp, address publisher)
    {
        Entry storage entry = entries[submissionId][index];
        return (entry.dataHash, entry.action, entry.timestamp, entry.publisher);
    }
}
